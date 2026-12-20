@php
    $input = 'w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 disabled:bg-gray-50 disabled:text-gray-500';
    $label = 'block text-xs font-medium text-gray-600 mb-1.5';
    $card  = 'bg-white rounded-2xl border border-gray-200 shadow-sm';
    $backgroundUrl = $defaultBackground ? asset($defaultBackground) : null;
@endphp
<div x-data x-init="$store.pageName = { name: @js($template->name), slug: 'certificate-templates' }">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <a href="{{ route('admin.certificates.templates') }}" class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-gray-800">
            <i class="bx bx-arrow-back"></i> Back to templates
        </a>
        @if($canManage)
            <div class="flex items-center gap-2">
                <span wire:dirty class="text-xs font-medium text-amber-600">Unsaved changes</span>
                <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                    class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition shadow-sm disabled:opacity-60">
                    <i class="bx bx-loader-alt animate-spin" wire:loading wire:target="save"></i>
                    <i class="bx bx-check" wire:loading.remove wire:target="save"></i>
                    Save template
                </button>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        <div class="xl:col-span-2 space-y-6">

            {{-- Preview --}}
            <div class="{{ $card }} overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">Background</h2>
                        <p class="text-xs text-gray-400">{{ $defaultBackground ? 'Blank certificate from the template config' : 'No background image in the template config yet' }}</p>
                    </div>
                </div>
                <div class="bg-gray-100 p-4 flex items-center justify-center min-h-48">
                    @if($backgroundUrl)
                        <img src="{{ $backgroundUrl }}" alt="Certificate background" class="max-h-[28rem] w-auto rounded-lg shadow-md bg-white">
                    @else
                        <div class="text-center text-gray-400">
                            <i class="bx bx-image text-4xl"></i>
                            <p class="text-xs mt-1">A developer adds it in the template config.</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Settings --}}
            <div class="{{ $card }} p-5 space-y-4">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">Template settings</h2>
                    <p class="text-xs text-gray-400">Printed on every certificate made from this template.</p>
                </div>
                @php
                    $textFields  = $settingFields->filter(fn ($f) => ($f['type'] ?? 'text') === 'text');
                    $imageFields = $settingFields->filter(fn ($f) => ($f['type'] ?? '') === 'image');
                @endphp
                @if($textFields->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($textFields as $field)
                            <div wire:key="set-{{ $field['key'] }}">
                                <label class="{{ $label }}">{{ $field['label'] }}</label>
                                <input wire:model="settings.{{ $field['key'] }}" type="text" class="{{ $input }}" @disabled(! $canManage) autocomplete="off">
                                @error('settings.' . $field['key']) <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                @endif
                @if($imageFields->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($imageFields as $field)
                            <div wire:key="img-{{ $field['key'] }}">
                                @if($canManage)
                                    <x-media-picker-field field="settings.{{ $field['key'] }}" :value="$settings[$field['key']] ?? null" :label="$field['label']" type="image" placeholder="Select image" />
                                @else
                                    <p class="{{ $label }}">{{ $field['label'] }}</p>
                                    @if(! empty($settings[$field['key']]) && ($src = file_path($settings[$field['key']], 'thumbnail')))
                                        <img src="{{ $src }}" alt="" class="h-20 rounded-lg border border-gray-200 object-contain bg-gray-50">
                                    @else
                                        <p class="text-xs text-gray-300">Not set</p>
                                    @endif
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
                @if($settingFields->isEmpty())
                    <p class="text-sm text-gray-400">This certificate type has no settings.</p>
                @endif
            </div>

            {{-- Form fields (read-only: defined in resources/certificate-templates/) --}}
            <div class="{{ $card }}">
                <div class="px-5 py-4 border-b border-gray-100">
                    <h2 class="text-sm font-semibold text-gray-900">Certificate fields</h2>
                    <p class="text-xs text-gray-400">
                        Fields for {{ Str::lower($template->type->label()) }}s.
                        Fields marked <span class="inline-flex items-center gap-0.5 text-sky-600"><i class="bx bx-link"></i>auto</span> are filled from the student.
                    </p>
                </div>

                <div class="p-5 space-y-5">
                    @forelse($previewSections as $section)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">{{ $section['title'] ?? 'Section' }}</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($section['fields'] as $field)
                                    <span class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-xs {{ isset($field['source']) ? 'border-sky-200 bg-sky-50 text-sky-700' : 'border-gray-200 bg-gray-50 text-gray-700' }}">
                                        @if(isset($field['source'])) <i class="bx bx-link"></i> @endif
                                        {{ $field['label'] ?? $field['name'] }}
                                        <span class="text-[10px] text-gray-400">{{ $field['type'] ?? 'text' }}</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400">This certificate type has no fields yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Side column --}}
        <div class="space-y-6">
            <div class="{{ $card }} p-5 space-y-4">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="bx bx-layout text-xl"></i></span>
                    <div class="min-w-0">
                        <p class="text-xs text-gray-400">Certificate template</p>
                        <p class="text-sm font-semibold text-gray-900 truncate">{{ $template->type->label() }}</p>
                    </div>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <p class="text-xs font-medium text-gray-600">Assigned courses</p>
                        @can('course.manage')
                            <a href="{{ route('admin.courses') }}" class="text-[11px] font-medium text-indigo-600 hover:underline">Change</a>
                        @endcan
                    </div>
                    <div class="flex flex-wrap gap-1">
                        @forelse($template->courses as $course)
                            <span class="inline-flex rounded-md bg-gray-100 px-2 py-0.5 text-xs {{ $course->is_active ? 'text-gray-700' : 'line-through text-gray-400' }}">{{ $course->name }}</span>
                        @empty
                            <span class="text-xs text-gray-400">No course yet: assign it on the Courses page.</span>
                        @endforelse
                    </div>
                </div>
                <div>
                    <label class="{{ $label }}">Template name <span class="text-red-500">*</span></label>
                    <input wire:model="name" type="text" class="{{ $input }}" @disabled(! $canManage)>
                    @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <p class="{{ $label }}">Design versions</p>
                    <ul class="rounded-xl border border-gray-200 divide-y divide-gray-100">
                        @forelse($versionCounts as $v => $count)
                            <li class="flex items-center justify-between px-3 py-2 text-sm">
                                <span class="flex items-center gap-2">
                                    <span class="font-mono text-gray-900">{{ $v }}</span>
                                    @if($v === $latestVersion)
                                        <span class="rounded bg-indigo-50 px-1.5 text-[10px] font-medium text-indigo-600">latest · used for new certificates</span>
                                    @endif
                                </span>
                                <span class="text-xs text-gray-400">{{ number_format($count) }} {{ Str::plural('certificate', $count) }}</span>
                            </li>
                        @empty
                            <li class="px-3 py-2 text-xs text-gray-400">No design version yet.</li>
                        @endforelse
                    </ul>
                    <p class="text-[11px] text-gray-400 mt-1">A developer adds a new version in <code>resources/certificate-templates/{{ $template->type->value }}/</code>. Existing certificates keep printing with their own version.</p>
                </div>
                <label class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 px-3 py-2.5 {{ $canManage ? 'cursor-pointer' : '' }}">
                    <span>
                        <span class="block text-sm font-medium text-gray-900">Active</span>
                        <span class="block text-[11px] text-gray-400">Only active templates can be used for new certificates.</span>
                    </span>
                    <input wire:model="is_active" type="checkbox" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" @disabled(! $canManage)>
                </label>
            </div>

        </div>
    </div>
</div>
