<?php

namespace App\Livewire\Admin\Institutes;

use App\Livewire\Traits\WithMediaPicker;
use App\Models\Institute;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Admin → Institutes. List + add / edit in a modal. */
class Institutes extends Component
{
    use WithMediaPicker;
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public bool $modal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $code = '';

    public string $registration_no = '';

    public string $license_no = '';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    public ?int $logo_id = null;

    public bool $is_active = true;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        abort_unless(auth()->user()->can('institute.manage'), 403);

        $this->resetForm();
        $this->modal = true;
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()->can('institute.manage'), 403);

        $institute = Institute::findOrFail($id);
        $this->resetForm();
        $this->editingId = $institute->id;
        foreach (['name', 'code', 'registration_no', 'license_no', 'email', 'phone', 'address'] as $field) {
            $this->{$field} = (string) $institute->{$field};
        }
        $this->logo_id = $institute->logo_id;
        $this->is_active = $institute->is_active;
        $this->modal = true;
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('institute.manage'), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('institutes', 'code')->ignore($this->editingId)],
            'registration_no' => ['nullable', 'string', 'max:100'],
            'license_no' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'logo_id' => ['nullable', 'integer', 'exists:files,id'],
            'is_active' => ['boolean'],
        ], [], ['registration_no' => 'registration number', 'license_no' => 'license number']);

        $validated = array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $validated);

        if ($this->editingId) {
            Institute::findOrFail($this->editingId)->update($validated);
            $message = 'Institute updated';
        } else {
            Institute::create($validated);
            $message = 'Institute added';
        }

        $this->modal = false;
        $this->resetForm();
        $this->dispatch('toast', ['type' => 'success', 'message' => $message]);
    }

    public function toggleActive(int $id): void
    {
        abort_unless(auth()->user()->can('institute.manage'), 403);

        $institute = Institute::findOrFail($id);
        $institute->update(['is_active' => ! $institute->is_active]);

        $this->dispatch('toast', ['type' => 'success', 'message' => $institute->name.($institute->is_active ? ' activated' : ' deactivated')]);
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()->can('institute.manage'), 403);

        $institute = Institute::withCount('enrollments')->findOrFail($id);
        if ($institute->enrollments_count > 0) {
            $this->dispatch('toast', ['type' => 'error', 'message' => "\"{$institute->name}\" has enrollments and cannot be deleted. Deactivate it instead."]);

            return;
        }

        $institute->delete();
        $this->dispatch('toast', ['type' => 'success', 'message' => "\"{$institute->name}\" deleted"]);
    }

    protected function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'code', 'registration_no', 'license_no', 'email', 'phone', 'address', 'logo_id', 'is_active']);
        $this->resetValidation();
    }

    public function render(): mixed
    {
        abort_unless(auth()->user()->can('institute.view'), 403);

        $term = trim($this->search);
        $institutes = Institute::query()
            ->withCount('enrollments')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'LIKE', "%{$term}%")
                ->orWhere('code', 'LIKE', "%{$term}%")
                ->orWhere('registration_no', 'LIKE', "%{$term}%")))
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.admin.institutes.institutes', [
            'institutes' => $institutes,
        ])->layout('layouts.admin.admin');
    }
}
