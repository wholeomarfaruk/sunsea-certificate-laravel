<?php

namespace App\Livewire\Admin\Courses;

use App\Models\CertificateTemplate;
use App\Models\Course;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin → Courses. List + add / edit in a modal, including which certificate
 * templates the course awards.
 */
class Courses extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public bool $modal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    public bool $is_active = true;

    public $sort_order = 0;

    /** Ids of the certificate templates assigned to the course. */
    public array $templateIds = [];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        abort_unless(auth()->user()->can('course.manage'), 403);

        $this->resetForm();
        $this->modal = true;
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()->can('course.manage'), 403);

        $course = Course::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $course->id;
        $this->name = $course->name;
        $this->description = (string) $course->description;
        $this->is_active = $course->is_active;
        $this->sort_order = $course->sort_order;
        $this->templateIds = $course->certificateTemplates()->pluck('certificate_templates.id')->map(fn ($id) => (string) $id)->all();
        $this->modal = true;
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('course.manage'), 403);

        $this->name = trim($this->name);
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('courses', 'name')->ignore($this->editingId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'templateIds' => ['array'],
            'templateIds.*' => ['integer', 'exists:certificate_templates,id'],
        ], [], ['sort_order' => 'order', 'templateIds.*' => 'certificate']);
        unset($validated['templateIds']);

        $validated['description'] = $validated['description'] ?: null;

        if ($this->editingId) {
            $course = Course::findOrFail($this->editingId);
            $course->update($validated);
            $message = 'Course updated';
        } else {
            $course = Course::create($validated);
            $message = 'Course added';
        }
        // Unassigning only stops new certificates; existing ones keep their course.
        $course->certificateTemplates()->sync(array_map('intval', $this->templateIds));

        $this->modal = false;
        $this->resetForm();
        $this->dispatch('toast', ['type' => 'success', 'message' => $message]);
    }

    public function toggleActive(int $id): void
    {
        abort_unless(auth()->user()->can('course.manage'), 403);

        $course = Course::findOrFail($id);
        $course->update(['is_active' => ! $course->is_active]);

        $this->dispatch('toast', ['type' => 'success', 'message' => $course->name.($course->is_active ? ' activated' : ' deactivated')]);
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()->can('course.manage'), 403);

        $course = Course::withCount('certificates')->findOrFail($id);
        if ($course->certificates_count > 0) {
            $this->dispatch('toast', ['type' => 'error', 'message' => "\"{$course->name}\" has certificates and cannot be deleted. Deactivate it instead."]);

            return;
        }

        $course->certificateTemplates()->detach();
        $course->delete();
        $this->dispatch('toast', ['type' => 'success', 'message' => "\"{$course->name}\" deleted"]);
    }

    protected function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'description', 'is_active', 'templateIds']);
        $this->sort_order = (int) (Course::max('sort_order') ?? 0) + 1;
        $this->resetValidation();
    }

    public function render(): mixed
    {
        abort_unless(auth()->user()->can('course.view'), 403);

        $courses = Course::query()
            ->with('certificateTemplates')
            ->withCount('certificates')
            ->when(trim($this->search) !== '', fn ($q) => $q->where('name', 'LIKE', '%'.trim($this->search).'%'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.admin.courses.courses', [
            'courses' => $courses,
            'totalCount' => Course::count(),
            'activeCount' => Course::where('is_active', true)->count(),
            'templates' => CertificateTemplate::allTypes(),
        ])->layout('layouts.admin.admin');
    }
}
