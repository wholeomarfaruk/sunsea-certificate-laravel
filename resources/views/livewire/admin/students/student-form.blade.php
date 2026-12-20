@php
    $isEdit = (bool) $profile?->exists;
    $input  = 'w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500';
    $label  = 'block text-xs font-medium text-gray-600 mb-1.5';
    $card   = 'bg-white rounded-2xl border border-gray-200 shadow-sm';
@endphp
<div x-data x-init="$store.pageName = { name: @js($isEdit ? 'Edit Student' : 'New Student'), slug: 'students' }">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <a href="{{ $isEdit ? route('admin.students.show', $profile) : route('admin.students.index') }}"
            class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-gray-800">
            <i class="bx bx-arrow-back"></i> {{ $isEdit ? 'Back to student' : 'Back to students' }}
        </a>
        <div class="flex items-center gap-2">
            <span wire:dirty class="text-xs font-medium text-amber-600">Unsaved changes</span>
            <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition shadow-sm disabled:opacity-60">
                <i class="bx bx-loader-alt animate-spin" wire:loading wire:target="save"></i>
                <i class="bx bx-check" wire:loading.remove wire:target="save"></i>
                {{ $isEdit ? 'Save changes' : 'Add student' }}
            </button>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            Please fix the highlighted fields{{ $errors->count() > 1 ? ' (' . $errors->count() . ' issues)' : '' }}.
        </div>
    @endif

    <form wire:submit.prevent="save" class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        <div class="xl:col-span-2 space-y-6">

            {{-- Personal --}}
            <div class="{{ $card }} p-5 space-y-4">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">Personal information</h2>
                    <p class="text-xs text-gray-400">Printed on certificates exactly as written here.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="{{ $label }}">Full name <span class="text-red-500">*</span></label>
                        <input wire:model="full_name" type="text" class="{{ $input }}" autocomplete="off" placeholder="e.g. MD SHIMUL HASAN">
                        @error('full_name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Father's name</label>
                        <input wire:model="father_name" type="text" class="{{ $input }}" autocomplete="off">
                        @error('father_name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Mother's name</label>
                        <input wire:model="mother_name" type="text" class="{{ $input }}" autocomplete="off">
                        @error('mother_name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Date of birth</label>
                        <x-date-input wire:model="date_of_birth" placeholder="Select date of birth" />
                        @error('date_of_birth') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Gender</label>
                        <select wire:model="gender" class="{{ $input }}">
                            <option value="">—</option>
                            @foreach($genders as $g)
                                <option value="{{ $g->slug }}">{{ $g->name }}</option>
                            @endforeach
                        </select>
                        @error('gender') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Contact --}}
            <div class="{{ $card }} p-5 space-y-4">
                <h2 class="text-sm font-semibold text-gray-900">Contact</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-phone-input code="country_code" phone="phone" label="Phone" />
                    <div>
                        <label class="{{ $label }}">Emergency contact number</label>
                        <input wire:model="emergency_phone" type="text" class="{{ $input }}" autocomplete="off">
                        @error('emergency_phone') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="{{ $label }}">Email</label>
                        <input wire:model="email" type="email" class="{{ $input }}" autocomplete="off">
                        @error('email') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="{{ $label }}">Address</label>
                        <input wire:model="address" type="text" class="{{ $input }}" autocomplete="off">
                        @error('address') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Identity --}}
            <div class="{{ $card }} p-5 space-y-4">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">Identity documents</h2>
                    <p class="text-xs text-gray-400">Fill in whichever the student has. Welder certificates use these.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="{{ $label }}">NID number</label>
                        <input wire:model="nid_number" type="text" class="{{ $input }} font-mono" autocomplete="off">
                        @error('nid_number') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Passport number</label>
                        <input wire:model="passport_number" type="text" class="{{ $input }} font-mono" autocomplete="off">
                        @error('passport_number') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Birth certificate number</label>
                        <input wire:model="birth_certificate_number" type="text" class="{{ $input }} font-mono" autocomplete="off">
                        @error('birth_certificate_number') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Side column --}}
        <div class="space-y-6">
            <div class="{{ $card }} p-5 space-y-4">
                <div>
                    @if($editingStudentId)
                        <label class="{{ $label }}">Student ID</label>
                        <div class="flex items-center gap-2">
                            <input wire:model="student_id" type="text" class="{{ $input }} font-mono" autocomplete="off" autofocus
                                wire:keydown.escape="cancelStudentId">
                            <button type="button" wire:click="cancelStudentId" title="Cancel"
                                class="shrink-0 inline-flex items-center justify-center w-9 h-9 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-800 transition">
                                <i class="bx bx-x text-lg"></i>
                            </button>
                        </div>
                        @error('student_id')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @else
                            <p class="text-xs text-amber-600 mt-1">Changes when you save. Must be unique.</p>
                        @enderror
                    @else
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-sm font-semibold text-gray-900">Student ID</h2>
                            <div class="flex items-center gap-1.5">
                                <span class="font-mono text-sm {{ $studentId ? 'text-gray-900' : 'text-gray-400' }}">{{ $studentId ?? 'Assigned on save' }}</span>
                                @if($isEdit && $studentId)
                                    <button type="button" wire:click="editStudentId" title="Edit student ID"
                                        class="inline-flex items-center justify-center w-7 h-7 rounded-md text-gray-400 hover:bg-gray-100 hover:text-indigo-600 transition">
                                        <i class="bx bx-pencil"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
                <div>
                    <label class="{{ $label }}">Status</label>
                    <div class="grid grid-cols-3 gap-1 rounded-lg bg-gray-100 p-0.5">
                        @foreach($statuses as $s)
                            <button type="button" wire:click="$set('status', '{{ $s->value }}')"
                                class="px-2 py-1.5 text-xs font-medium rounded-md transition {{ $status === $s->value ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
                                {{ $s->label() }}
                            </button>
                        @endforeach
                    </div>
                    @error('status') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="{{ $card }} p-5">
                <x-media-picker-field field="avatar_id" :value="$avatar_id" label="Photo" type="image" placeholder="Select photo" />
            </div>

            @if($isEdit)
                <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4 text-xs text-gray-500 leading-relaxed">
                    <i class="bx bx-info-circle"></i>
                    This student is a master profile. Login access and other profile types are managed from
                    @can('profile.edit')
                        <a href="{{ route('admin.profiles.edit', $profile) }}" class="text-indigo-600 hover:underline">the profile page</a>.
                    @else
                        the profile page.
                    @endcan
                </div>
            @endif
        </div>
    </form>
</div>
