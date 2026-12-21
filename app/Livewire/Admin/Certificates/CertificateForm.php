<?php

namespace App\Livewire\Admin\Certificates;

use App\Enums\Certificate\Status;
use App\Enums\Certificate\Type;
use App\Livewire\Traits\WithMediaPicker;
use App\Models\CertificateTemplate;
use App\Models\Course;
use App\Models\StudentCertificate;
use App\Models\StudentEnrollment;
use App\Services\CertificatePdf;
use App\Services\CertificateService;
use App\Support\CertificateSchema;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Admin → Certificates → Create / Edit. Fields come from the certificate's
 * template version (CertificateSchema); student / enrollment data is filled
 * in automatically. Saving edits the certificate in place, whatever its
 * status. Any template version can be chosen (the latest by default), so an
 * old design can still be printed, or a certificate moved to the newest one.
 *
 *  create: /admin/certificates/create?enrollment=12&type=test[&course=3]
 *  edit:   /admin/certificates/{uuid}/edit
 */
class CertificateForm extends Component
{
    use WithMediaPicker;

    public ?StudentCertificate $certificate = null;

    public int $enrollmentId = 0;

    public string $type = 'test';

    public string $courseId = '';

    /** Field values keyed by schema field name. */
    public array $data = [];

    /** Template (design) version the fields come from, e.g. "v2". */
    public string $templateVersion = '';

    public function mount(CertificateService $service, ?StudentCertificate $certificate = null)
    {
        if ($certificate?->exists) {
            abort_unless(auth()->user()->can('certificate.view'), 403);

            $this->certificate = $certificate->load('template');
            $this->enrollmentId = $certificate->student_enrollment_id;
            $this->type = $certificate->type->value;
            $this->courseId = (string) ($certificate->course_id ?? '');
            $this->data = $certificate->data ?? [];
            $this->templateVersion = (string) CertificateSchema::resolve($certificate->type, $certificate->template_version);

            return null;
        }

        abort_unless(auth()->user()->can('certificate.edit'), 403);

        $this->enrollmentId = (int) request()->query('enrollment');
        abort_unless(StudentEnrollment::whereKey($this->enrollmentId)->exists(), 404);

        $this->type = Type::tryFrom((string) request()->query('type'))?->value ?? Type::TEST->value;

        if ($current = $service->current($this->enrollment, Type::from($this->type))) {
            return $this->redirectRoute('admin.certificates.edit', ['certificate' => $current->uuid]);
        }

        $this->templateVersion = (string) CertificateSchema::latest(Type::from($this->type));
        $this->courseId = (string) (request()->query('course') ?: $this->guessCourseId());
        $this->data = $this->template ? $service->autofill($this->enrollment, $this->template, $this->course, $this->templateVersion) : [];

        return null;
    }

    /** The enrollment's course, else that of its other certificates, else the only course offering this type. */
    protected function guessCourseId(): ?int
    {
        $fromEnrollment = $this->enrollment->course_id;
        if ($fromEnrollment && $this->courses->contains('id', $fromEnrollment)) {
            return $fromEnrollment;
        }

        $fromSiblings = $this->enrollment->certificates()->whereNotNull('course_id')->value('course_id');

        if ($fromSiblings && $this->courses->contains('id', $fromSiblings)) {
            return $fromSiblings;
        }

        return $this->courses->count() === 1 ? $this->courses->first()->id : null;
    }

    /* ───────────────────────── Computed ───────────────────────── */

    #[Computed]
    public function enrollment(): StudentEnrollment
    {
        return StudentEnrollment::with(['student.profile.types', 'institute'])->findOrFail($this->enrollmentId);
    }

    /** Courses that award this certificate type (plus the certificate's own course). */
    #[Computed]
    public function courses(): Collection
    {
        return Course::query()
            ->where(fn ($q) => $q
                ->whereHas('certificateTemplates', fn ($t) => $t->where('type', $this->type)->where('is_active', true))
                ->orWhere('id', (int) $this->courseId))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    #[Computed]
    public function template(): ?CertificateTemplate
    {
        if ($this->courseId === '') {
            return null;
        }

        // An existing certificate keeps its template, even if later unassigned.
        $own = $this->certificate?->template;
        if ($own && $own->type->value === $this->type && (string) $this->certificate->course_id === $this->courseId) {
            return $own;
        }

        return CertificateTemplate::ofType($this->type)
            ->active()
            ->whereHas('courses', fn ($q) => $q->whereKey((int) $this->courseId))
            ->first();
    }

    #[Computed]
    public function course(): ?Course
    {
        return $this->courseId === '' ? null : Course::withTrashed()->find((int) $this->courseId);
    }

    #[Computed]
    public function sections(): array
    {
        return $this->template ? (CertificateSchema::form(Type::from($this->type), $this->templateVersion)['sections'] ?? []) : [];
    }

    #[Computed]
    public function autofillValues(): array
    {
        return $this->template ? app(CertificateService::class)->autofill($this->enrollment, $this->template, $this->course, $this->templateVersion) : [];
    }

    #[Computed]
    public function latestVersion(): ?string
    {
        return CertificateSchema::latest(Type::from($this->type));
    }

    /** Template versions that can be chosen, oldest first. */
    #[Computed]
    public function availableVersions(): array
    {
        return CertificateSchema::versions(Type::from($this->type));
    }

    #[Computed]
    public function versions(): Collection
    {
        if (! $this->certificate) {
            return collect();
        }

        return StudentCertificate::with(['issuer', 'creator'])
            ->where('student_enrollment_id', $this->enrollmentId)
            ->where('type', $this->type)
            ->orderByDesc('version')
            ->get();
    }

    /**
     * Read-only without edit permission, for old rows (pre in-place editing),
     * and for issued certificates unless the user may issue.
     */
    #[Computed]
    public function readOnly(): bool
    {
        $user = auth()->user();

        return ! $user->can('certificate.edit')
            || ($this->certificate && ! $this->certificate->is_current)
            || ($this->certificate && $this->certificate->status->isVerifiable() && ! $user->can('certificate.issue'));
    }

    /* ───────────────────────── Interactions ───────────────────────── */

    public function updatedCourseId(): void
    {
        unset($this->template, $this->course, $this->sections, $this->autofillValues);

        // Fill only empty fields, so values already typed are kept.
        foreach ($this->autofillValues as $name => $value) {
            if (blank($this->data[$name] ?? null)) {
                $this->data[$name] = $value;
            }
        }
    }

    public function updatedType()
    {
        if ($this->certificate) {
            return null;
        }

        $type = Type::from($this->type);
        if ($current = app(CertificateService::class)->current($this->enrollment, $type)) {
            return $this->redirectRoute('admin.certificates.edit', ['certificate' => $current->uuid]);
        }

        $this->templateVersion = (string) CertificateSchema::latest($type);
        unset($this->latestVersion, $this->availableVersions);

        unset($this->courses);
        if (! $this->courses->contains('id', (int) $this->courseId)) {
            $this->courseId = (string) ($this->guessCourseId() ?? '');
        }
        $this->updatedCourseId();

        return null;
    }

    /**
     * Use another template version (design) for this certificate. Values of
     * fields that exist in both versions are kept; new fields are filled from
     * the student where possible. Saved with the next save.
     */
    public function useTemplateVersion(string $version): void
    {
        abort_if($this->readOnly, 403);
        abort_unless(in_array($version, $this->availableVersions, true), 422);

        if ($version === $this->templateVersion) {
            return;
        }

        $this->templateVersion = $version;
        unset($this->sections, $this->autofillValues);

        foreach ($this->autofillValues as $name => $value) {
            if (blank($this->data[$name] ?? null)) {
                $this->data[$name] = $value;
            }
        }

        $this->dispatch('toast', ['type' => 'info', 'message' => "Using template {$version}. Check the fields, then save."]);
    }

    public function useLatestTemplate(): void
    {
        $this->useTemplateVersion((string) $this->latestVersion);
    }

    /** Refill one section from the student / enrollment, overwriting its values. */
    public function autofillSection(int $index): void
    {
        foreach ($this->sections[$index]['fields'] ?? [] as $field) {
            $name = $field['name'] ?? null;
            if ($name && array_key_exists($name, $this->autofillValues)) {
                $this->data[$name] = $this->autofillValues[$name];
            }
        }
    }

    /** Media picker targets are "data.<field>". */
    public function mediaSelected($field, $id)
    {
        if (str_starts_with($field, 'data.')) {
            $this->data[substr($field, 5)] = is_array($id) ? ($id[0] ?? null) : $id;

            return;
        }

        $this->{$field} = $id;
    }

    public function removeMedia($field, $id = null)
    {
        if (str_starts_with($field, 'data.')) {
            $this->data[substr($field, 5)] = null;

            return;
        }

        $this->{$field} = null;
    }

    /* ───────────────────────── Save / issue ───────────────────────── */

    public function save(CertificateService $service)
    {
        abort_unless(auth()->user()->can('certificate.edit'), 403);
        abort_if($this->readOnly, 403);

        $certificate = $this->persist($service);
        if (! $certificate) {
            return null;
        }

        return $this->afterSave($certificate, $certificate->status === Status::DRAFT ? 'Certificate saved as draft' : 'Certificate saved');
    }

    public function issue(CertificateService $service)
    {
        abort_unless(auth()->user()->can('certificate.issue') && auth()->user()->can('certificate.edit'), 403);
        abort_if($this->readOnly, 403);
        // Drafts and void certificates can be issued (again); issued ones stay as they are.
        abort_if($this->certificate?->status->isVerifiable(), 403);

        $certificate = $this->persist($service);
        if (! $certificate) {
            return null;
        }

        $service->issue($certificate);

        return $this->afterSave($certificate, 'Certificate issued');
    }

    public function void(CertificateService $service)
    {
        abort_unless(auth()->user()->can('certificate.issue'), 403);
        abort_unless($this->certificate?->is_current, 403);

        $service->void($this->certificate);

        return $this->afterSave($this->certificate, 'Certificate voided');
    }

    protected function persist(CertificateService $service): ?StudentCertificate
    {
        $template = $this->template;
        if (! $template) {
            $this->addError('courseId', 'Choose a course that awards the '.Type::from($this->type)->label().'.');

            return null;
        }

        $this->validate([
            'data' => ['array'],
            'data.*' => ['nullable', 'max:5000'],
        ], [], ['data.*' => 'field']);

        $version = CertificateSchema::resolve($template->type, $this->templateVersion);
        $fields = CertificateSchema::fields(CertificateSchema::form($template->type, $version));
        $data = collect($this->data)
            ->only(array_keys($fields))
            ->map(fn ($v) => is_string($v) ? trim($v) : $v)
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->all();

        if (! $this->checkUnique($template->type, $fields, $data)) {
            return null;
        }

        return $service->save($this->enrollment, $template, $this->course, $data, $version);
    }

    /**
     * Fields marked "unique" in the template (certificate number, welder ID…)
     * may not repeat a value of another student's certificate of this type.
     * Case and surrounding spaces are ignored; deleted certificates don't count.
     */
    protected function checkUnique(Type $type, array $fields, array $data): bool
    {
        $unique = collect($fields)
            ->filter(fn ($field, $name) => ($field['unique'] ?? false) && is_string($data[$name] ?? null))
            ->keys();

        if ($unique->isEmpty()) {
            return true;
        }

        $normalize = fn ($v) => mb_strtolower(trim((string) $v));

        $others = StudentCertificate::query()
            ->where('type', $type->value)
            ->where('student_enrollment_id', '!=', $this->enrollmentId)
            ->get(['id', 'data']);

        $ok = true;
        foreach ($unique as $name) {
            $value = $normalize($data[$name]);
            if ($others->contains(fn ($c) => $normalize($c->data[$name] ?? '') === $value)) {
                $label = $fields[$name]['label'] ?? $name;
                $this->addError('data.'.$name, "This {$label} is already used on another certificate.");
                $ok = false;
            }
        }

        if (! $ok) {
            $this->dispatch('toast', ['type' => 'error', 'message' => 'Not saved: a number is already used on another certificate.']);
        }

        return $ok;
    }

    protected function afterSave(StudentCertificate $certificate, string $message)
    {
        if ($this->certificate?->id !== $certificate->id) {
            session()->flash('toast', ['type' => 'success', 'message' => $message]);

            return $this->redirectRoute('admin.certificates.edit', ['certificate' => $certificate->uuid]);
        }

        $this->certificate = $certificate->fresh('template');
        unset($this->versions, $this->readOnly);
        $this->dispatch('toast', ['type' => 'success', 'message' => $message]);

        return null;
    }

    public function render(): mixed
    {
        $enrollment = $this->enrollment;
        $profile = $enrollment->student?->profile;

        return view('livewire.admin.certificates.certificate-form', [
            'enrollment' => $enrollment,
            'profile' => $profile,
            'studentNo' => $profile?->codeFor('student'),
            'typeEnum' => Type::from($this->type),
            'types' => Type::cases(),
            'statusEnum' => $this->certificate?->status ?? Status::DRAFT,
            'canPdf' => $this->certificate && app(CertificatePdf::class)->canRender($this->certificate),
            'latestVersion' => $this->latestVersion,
            'availableVersions' => $this->availableVersions,
            'currentVersion' => $this->certificate && ! $this->certificate->is_current
                ? $this->versions->firstWhere('is_current', true)
                : null,
        ])->layout('layouts.admin.admin');
    }
}
