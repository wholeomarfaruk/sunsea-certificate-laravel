<?php

namespace App\Livewire\Admin\Students;

use App\Enums\Profile\Status;
use App\Livewire\Traits\WithMediaPicker;
use App\Models\Gender;
use App\Models\Profile;
use App\Models\ProfileType;
use App\Models\ProfileTypeAssignment;
use App\Models\StudentProfile;
use App\Services\ProfileService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Admin → Students → Add / Edit. Saves the master profile (name, contact,
 * photo, status) and the student-only data in one go.
 */
class StudentForm extends Component
{
    use WithMediaPicker;

    public ?Profile $profile = null;

    /* Master profile */
    public string $full_name = '';

    public string $date_of_birth = '';

    public string $gender = '';

    public string $email = '';

    public string $country_code = '';

    public string $phone = '';

    public string $address = '';

    public ?int $avatar_id = null;

    public string $status = 'active';

    /* Student-only */
    public string $father_name = '';

    public string $mother_name = '';

    public string $emergency_phone = '';

    public string $nid_number = '';

    public string $passport_number = '';

    public string $birth_certificate_number = '';

    /* Student ID (the student type assignment's code): locked until the pencil is clicked */
    public string $student_id = '';

    public bool $editingStudentId = false;

    public function mount(?Profile $profile = null): void
    {
        if ($profile?->exists) {
            abort_unless(auth()->user()->can('student.edit'), 403);
            $this->profile = $profile->load('student', 'types');
            $this->fillFromProfile();

            return;
        }

        abort_unless(auth()->user()->can('student.create'), 403);
        $this->country_code = (string) default_phone_code();
    }

    protected function fillFromProfile(): void
    {
        $p = $this->profile;
        $s = $p->student;

        $this->full_name = (string) $p->display_name;
        $this->date_of_birth = (string) $p->date_of_birth?->format('Y-m-d');
        $this->gender = (string) $p->gender;
        $this->email = (string) $p->email;
        $this->country_code = (string) ($p->country_code ?: default_phone_code());
        $this->phone = (string) $p->phone;
        $this->address = (string) $p->address_line_1;
        $this->avatar_id = $p->avatar_id;
        $this->status = $p->status?->value ?? 'active';

        $this->father_name = (string) $s?->father_name;
        $this->mother_name = (string) $s?->mother_name;
        $this->emergency_phone = (string) $s?->emergency_phone;
        $this->nid_number = (string) $s?->nid_number;
        $this->passport_number = (string) $s?->passport_number;
        $this->birth_certificate_number = (string) $s?->birth_certificate_number;
        $this->student_id = (string) $p->codeFor(StudentProfile::PROFILE_TYPE);
    }

    protected function studentAssignment(): ?ProfileTypeAssignment
    {
        return $this->profile?->assignments()
            ->whereHas('type', fn ($q) => $q->where('slug', StudentProfile::PROFILE_TYPE))
            ->first();
    }

    public function editStudentId(): void
    {
        abort_unless($this->profile?->exists && auth()->user()->can('student.edit'), 403);
        $this->editingStudentId = true;
    }

    public function cancelStudentId(): void
    {
        $this->resetValidation('student_id');
        $this->student_id = (string) $this->profile?->codeFor(StudentProfile::PROFILE_TYPE);
        $this->editingStudentId = false;
    }

    protected function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'country_code' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'avatar_id' => ['nullable', 'integer', 'exists:files,id'],
            'status' => ['required', Rule::in(Status::values())],
            'father_name' => ['nullable', 'string', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:255'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
            'nid_number' => ['nullable', 'string', 'max:100'],
            'passport_number' => ['nullable', 'string', 'max:100'],
            'birth_certificate_number' => ['nullable', 'string', 'max:100'],
            // Codes are unique across every profile type (trashed rows included)
            'student_id' => $this->editingStudentId
                ? ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9-]+$/',
                    Rule::unique('profile_type_assignments', 'code')->ignore($this->studentAssignment()?->id)]
                : ['nullable'],
        ];
    }

    public function save(ProfileService $service)
    {
        $isNew = ! $this->profile?->exists;
        abort_unless(auth()->user()->can($isNew ? 'student.create' : 'student.edit'), 403);

        $this->student_id = trim($this->student_id);
        $this->validate($this->rules(), [], [
            'nid_number' => 'NID number',
            'birth_certificate_number' => 'birth certificate number',
            'student_id' => 'student ID',
        ]);

        $name = trim($this->full_name);
        $profileData = [
            'kind' => 'individual',
            'display_name' => $name,
            'first_name' => $name,
            'last_name' => null,
            'gender' => $this->gender,
            'date_of_birth' => $this->date_of_birth ?: null,
            'email' => $this->email,
            'country_code' => $this->phone !== '' ? $this->country_code : null,
            'phone' => $this->phone,
            'address_line_1' => $this->address,
            'avatar_id' => $this->avatar_id,
            'status' => $this->status,
        ];

        $studentData = collect([
            'father_name' => $this->father_name,
            'mother_name' => $this->mother_name,
            'emergency_phone' => $this->emergency_phone,
            'nid_number' => $this->nid_number,
            'passport_number' => $this->passport_number,
            'birth_certificate_number' => $this->birth_certificate_number,
        ])->map(fn ($v) => trim($v) === '' ? null : trim($v))->all();

        $profile = DB::transaction(function () use ($service, $profileData, $studentData, $isNew) {
            if ($isNew) {
                $type = ProfileType::where('slug', StudentProfile::PROFILE_TYPE)->firstOrFail();
                $profile = $service->create($profileData, [$type->id => []]);
            } else {
                $profile = $service->update($this->profile, $profileData);
                if (! $profile->assignments()->whereHas('type', fn ($q) => $q->where('slug', StudentProfile::PROFILE_TYPE))->exists()) {
                    $service->attachType($profile, StudentProfile::PROFILE_TYPE);
                }

                if ($this->editingStudentId && ($assignment = $this->studentAssignment())
                    && $assignment->code !== $this->student_id) {
                    $assignment->update(['code' => $this->student_id]);
                }
            }

            StudentProfile::updateOrCreate(['profile_id' => $profile->id], $studentData);

            return $profile;
        });

        session()->flash('toast', ['type' => 'success', 'message' => $isNew ? "\"{$profile->display_name}\" added" : 'Student saved']);

        return $this->redirectRoute('admin.students.show', ['profile' => $profile->uuid]);
    }

    public function render(): mixed
    {
        return view('livewire.admin.students.student-form', [
            'genders' => Gender::active()->get(),
            'statuses' => Status::cases(),
            'studentId' => $this->profile?->codeFor(StudentProfile::PROFILE_TYPE),
        ])->layout('layouts.admin.admin');
    }
}
