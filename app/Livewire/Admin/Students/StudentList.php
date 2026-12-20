<?php

namespace App\Livewire\Admin\Students;

use App\Enums\Certificate\Status as CertificateStatus;
use App\Enums\Profile\Status;
use App\Models\Profile;
use App\Models\StudentCertificate;
use App\Models\StudentEnrollment;
use App\Models\StudentProfile;
use App\Services\ProfileService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin → Students. Every master profile holding the "student" type, with
 * search (name, student no, phone, email, NID / passport), status filter and trash.
 */
class StudentList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: false)]
    public bool $trashed = false;

    public int $perPage = 15;

    public function updating($property): void
    {
        if (in_array($property, ['search', 'status', 'trashed', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'status', 'trashed']);
        $this->resetPage();
    }

    public function delete(string $uuid, ProfileService $service): void
    {
        abort_unless(auth()->user()->can('student.delete'), 403);

        $profile = Profile::with('user')->where('uuid', $uuid)->firstOrFail();
        if ($profile->user?->hasRole('superadmin')) {
            $this->dispatch('toast', ['type' => 'error', 'message' => 'A profile linked to the superadmin cannot be deleted']);

            return;
        }

        $service->delete($profile);
        $this->dispatch('toast', ['type' => 'success', 'message' => "\"{$profile->display_name}\" moved to trash"]);
    }

    public function restore(string $uuid): void
    {
        abort_unless(auth()->user()->can('student.delete'), 403);

        $profile = Profile::onlyTrashed()->where('uuid', $uuid)->firstOrFail();
        $profile->restore();

        $this->dispatch('toast', ['type' => 'success', 'message' => "\"{$profile->display_name}\" restored"]);
    }

    protected function baseQuery(): Builder
    {
        return Profile::query()->ofType(StudentProfile::PROFILE_TYPE, activeOnly: false);
    }

    public function render(): mixed
    {
        abort_unless(auth()->user()->can('student.view'), 403);

        $term = trim($this->search);

        $students = $this->baseQuery()
            ->with(['types', 'avatar', 'student' => fn ($q) => $q->withCount(['enrollments', 'certificates'])])
            ->when($this->trashed, fn ($q) => $q->onlyTrashed())
            ->when($term !== '', fn ($q) => $q->where(fn (Builder $q) => $q
                ->search($term)
                ->orWhereHas('student', fn (Builder $s) => $s
                    ->where('father_name', 'LIKE', "%{$term}%")
                    ->orWhere('nid_number', 'LIKE', "%{$term}%")
                    ->orWhere('passport_number', 'LIKE', "%{$term}%")
                    ->orWhere('birth_certificate_number', 'LIKE', "%{$term}%"))
                ->orWhereHas('student.enrollments', fn (Builder $e) => $e
                    ->where('roll_no', $term)
                    ->orWhere('reg_no', $term)
                    ->orWhere('serial_no', $term))))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->latest()
            ->paginate($this->perPage);

        return view('livewire.admin.students.student-list', [
            'students' => $students,
            'statuses' => Status::cases(),
            'stats' => [
                'students' => $this->baseQuery()->count(),
                'enrollments' => StudentEnrollment::count(),
                'issued' => StudentCertificate::current()->where('status', CertificateStatus::ISSUED->value)->count(),
                'drafts' => StudentCertificate::current()->where('status', CertificateStatus::DRAFT->value)->count(),
            ],
            'trashedCount' => $this->baseQuery()->onlyTrashed()->count(),
        ])->layout('layouts.admin.admin');
    }
}
