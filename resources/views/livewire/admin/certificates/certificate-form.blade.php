@php
    $input = 'w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 disabled:bg-gray-50 disabled:text-gray-600';
    $label = 'block text-xs font-medium text-gray-600 mb-1.5';
    $card  = 'bg-white rounded-2xl border border-gray-200 shadow-sm';
    $readOnly = $this->readOnly;
    $canIssue = auth()->user()->can('certificate.issue');
    $isNew = ! $certificate;
    $typeIcons = ['test' => 'bx-clipboard', 'course' => 'bx-award', 'welder' => 'bx-wrench'];
    $isDraft = ! $certificate || $certificate->status === \App\Enums\Certificate\Status::DRAFT;
    $canBeIssued = $isNew || in_array($certificate->status, [\App\Enums\Certificate\Status::DRAFT, \App\Enums\Certificate\Status::VOID], true);
    $outdated = $certificate && $latestVersion && $templateVersion !== $latestVersion;
@endphp
<div x-data x-init="$store.pageName = { name: @js($typeEnum->label()), slug: 'certificates' }">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <a href="{{ $profile ? route('admin.students.show', $profile) : route('admin.certificates.index') }}"
            class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-gray-800">
            <i class="bx bx-arrow-back"></i> Back to {{ $profile ? 'student' : 'certificates' }}
        </a>
        <div class="flex flex-wrap items-center gap-2">
            @if($canPdf)
                <a href="{{ route('admin.certificates.pdf', ['certificate' => $certificate, 'preview' => 1]) }}" target="_blank" title="Preview PDF"
                    class="inline-flex items-center justify-center w-10 h-10 text-gray-600 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition">
                    <i class="bx bx-show text-lg"></i>
                </a>
                <a href="{{ route('admin.certificates.pdf', $certificate) }}"
                    title="{{ $certificate->status === \App\Enums\Certificate\Status::ISSUED ? 'Download the certificate as PDF' : 'Watermarked: only issued certificates print clean' }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium rounded-xl transition {{ $certificate->status === \App\Enums\Certificate\Status::ISSUED ? 'text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm' : 'text-gray-700 bg-white border border-gray-300 hover:bg-gray-50' }}">
                    <i class="bx bx-download"></i>
                    {{ $certificate->status === \App\Enums\Certificate\Status::ISSUED ? 'Download PDF' : Str::ucfirst($certificate->status->value).' PDF' }}
                </a>
            @endif
            @unless($readOnly)
                <span wire:dirty class="text-xs font-medium text-amber-600">Unsaved changes</span>
                @if($certificate && $certificate->status === \App\Enums\Certificate\Status::ISSUED && $canIssue)
                    <button type="button"
                        @click="Swal.fire({
                            title: 'Void this certificate?', text: 'It will no longer pass verification.',
                            icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', confirmButtonText: 'Void'
                        }).then(r => { if (r.isConfirmed) $wire.void() })"
                        class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-red-600 bg-white border border-red-200 rounded-xl hover:bg-red-50 transition">
                        <i class="bx bx-block"></i> Void
                    </button>
                @endif
                <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save,issue"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition disabled:opacity-60">
                    <i class="bx bx-loader-alt animate-spin" wire:loading wire:target="save"></i>
                    <i class="bx bx-save" wire:loading.remove wire:target="save"></i>
                    {{ $isDraft ? 'Save draft' : 'Save changes' }}
                </button>
                @if($canIssue && $canBeIssued)
                    <button type="button"
                        @click="Swal.fire({
                            title: @js($isNew || $isDraft ? 'Issue certificate?' : 'Issue this certificate again?'), text: 'Saves your changes and marks the certificate as issued.',
                            icon: 'question', showCancelButton: true, confirmButtonColor: '#4f46e5', confirmButtonText: 'Issue'
                        }).then(r => { if (r.isConfirmed) $wire.issue() })"
                        wire:loading.attr="disabled" wire:target="save,issue"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition shadow-sm disabled:opacity-60">
                        <i class="bx bx-loader-alt animate-spin" wire:loading wire:target="issue"></i>
                        <i class="bx bx-badge-check" wire:loading.remove wire:target="issue"></i>
                        {{ $isNew || $isDraft ? 'Issue' : 'Issue again' }}
                    </button>
                @endif
            @endunless
        </div>
    </div>

    {{-- Notices --}}
    @if($certificate && ! $certificate->is_current)
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 flex flex-wrap items-center gap-2">
            <i class="bx bx-history text-lg"></i>
            This is an old copy of the certificate, kept from before certificates were edited in place.
            @if($currentVersion)
                <a href="{{ route('admin.certificates.edit', $currentVersion) }}" class="font-medium underline">Open the certificate</a>
            @endif
        </div>
    @else
        @if($outdated)
            <div class="mb-4 rounded-xl border border-violet-200 bg-violet-50 px-4 py-3 text-sm text-violet-800 flex flex-wrap items-center gap-x-3 gap-y-2">
                <i class="bx bx-layer text-lg"></i>
                <span class="flex-1 min-w-60">
                    Made with template <strong class="font-mono">{{ $templateVersion }}</strong>; the latest is <strong class="font-mono">{{ $latestVersion }}</strong>.
                    It keeps printing with {{ $templateVersion }} until you update it.
                </span>
                @unless($readOnly)
                    <button type="button" wire:click="useLatestTemplate"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-violet-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-violet-700 transition">
                        <i class="bx bx-up-arrow-circle"></i> Update to {{ $latestVersion }}
                    </button>
                @endunless
            </div>
        @endif
        @if($certificate && $certificate->status->isVerifiable())
            <div class="mb-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800 flex items-start gap-2">
                <i class="bx bx-info-circle text-lg"></i>
                <span>
                    This certificate is <strong>{{ Str::lower($certificate->status->label()) }}</strong>.
                    @if($readOnly) Only users who can issue certificates can change it. @else Changes are saved to it directly and recorded in the activity log. @endif
                </span>
            </div>
        @endif
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- ═══════════ Form ═══════════ --}}
        <div class="xl:col-span-2 space-y-6">

            {{-- Certificate type + course --}}
            <div class="{{ $card }} p-5 space-y-4">
                @if($isNew)
                    <div>
                        <label class="{{ $label }}">Certificate type</label>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach($types as $t)
                                <button type="button" wire:click="$set('type', '{{ $t->value }}')"
                                    class="rounded-xl border px-3 py-2.5 text-sm font-medium flex items-center justify-center gap-2 transition
                                        {{ $type === $t->value ? 'border-indigo-500 bg-indigo-50 text-indigo-700 ring-1 ring-indigo-500' : 'border-gray-200 text-gray-600 hover:bg-gray-50' }}">
                                    <i class="bx {{ $typeIcons[$t->value] }}"></i> {{ Str::before($t->label(), ' Certificate') }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div>
                    <label class="{{ $label }}">Course <span class="text-red-500">*</span></label>
                    <select wire:model.live="courseId" class="{{ $input }}" @disabled($readOnly)>
                        <option value="">— Choose course —</option>
                        @foreach($this->courses as $course)
                            <option value="{{ $course->id }}">{{ $course->name }}</option>
                        @endforeach
                    </select>
                    @error('courseId') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    @if($this->courses->isEmpty())
                        <p class="text-xs text-amber-600 mt-1.5">
                            No course awards the {{ Str::lower($typeEnum->label()) }} yet.
                            @can('course.manage')
                                <a href="{{ route('admin.courses') }}" class="underline">Assign it to a course</a>.
                            @endcan
                        </p>
                    @endif
                </div>
                @if($availableVersions)
                    <div>
                        <label class="{{ $label }}">Template version</label>
                        <select wire:change="useTemplateVersion($event.target.value)" class="{{ $input }} font-mono" @disabled($readOnly || count($availableVersions) < 2)>
                            @foreach(array_reverse($availableVersions) as $v)
                                <option value="{{ $v }}" @selected($v === $templateVersion)>{{ $v }}{{ $v === $latestVersion ? ' (latest)' : '' }}</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-gray-400 mt-1">The design it is printed with. Changing it keeps the values of fields both versions share.</p>
                    </div>
                @endif
            </div>

            {{-- Schema sections --}}
            @if($this->template)
                @foreach($this->sections as $index => $section)
                    @php $canAutofill = collect($section['fields'] ?? [])->contains(fn ($f) => array_key_exists($f['name'] ?? '', $this->autofillValues)); @endphp
                    <div wire:key="section-{{ $type }}-{{ $courseId }}-{{ $index }}" class="{{ $card }} p-5 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-sm font-semibold text-gray-900">{{ $section['title'] ?? 'Details' }}</h2>
                            @if($canAutofill && ! $readOnly)
                                <button type="button" wire:click="autofillSection({{ $index }})"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-sky-600 hover:text-sky-700">
                                    <i class="bx bx-refresh"></i> Refill from student
                                </button>
                            @endif
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach($section['fields'] ?? [] as $field)
                                @php
                                    $name = $field['name'];
                                    $fieldType = $field['type'] ?? 'text';
                                    $auto = isset($field['source']) || array_key_exists($name, $this->autofillValues);
                                @endphp
                                <div wire:key="f-{{ $name }}" class="{{ in_array($fieldType, ['textarea', 'file'], true) ? 'sm:col-span-2' : '' }}">
                                    @if($fieldType === 'file')
                                        @if($readOnly)
                                            <p class="{{ $label }}">{{ $field['label'] ?? $name }}</p>
                                            @if(! empty($data[$name]) && ($src = file_path($data[$name], 'thumbnail')))
                                                <img src="{{ $src }}" alt="" class="h-24 rounded-lg border border-gray-200 object-contain bg-gray-50">
                                            @else
                                                <p class="text-xs text-gray-300">Not set</p>
                                            @endif
                                        @else
                                            <x-media-picker-field field="data.{{ $name }}" :value="$data[$name] ?? null" :label="$field['label'] ?? $name" type="image" placeholder="Select file" />
                                        @endif
                                    @else
                                        <label class="{{ $label }} flex items-center gap-1">
                                            {{ $field['label'] ?? $name }}
                                            @if($auto) <i class="bx bx-link text-sky-500" title="Filled from the student / enrollment"></i> @endif
                                        </label>
                                        @if($fieldType === 'textarea')
                                            <textarea wire:model="data.{{ $name }}" rows="3" class="{{ $input }}" @disabled($readOnly)></textarea>
                                        @else
                                            @if($fieldType === 'date')
                                            <x-date-input wire:model="data.{{ $name }}" :disabled="$readOnly" />
                                        @else
                                            <input wire:model="data.{{ $name }}" type="text" class="{{ $input }}" @disabled($readOnly) autocomplete="off">
                                        @endif
                                        @endif
                                    @endif
                                    @error('data.' . $name) <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @else
                <div class="{{ $card }} px-5 py-14 text-center">
                    <div class="w-14 h-14 mx-auto rounded-full bg-gray-100 flex items-center justify-center">
                        <i class="bx {{ $typeIcons[$type] }} text-2xl text-gray-400"></i>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-gray-700">Choose a course</p>
                    <p class="text-xs text-gray-400 mt-0.5">The certificate fields come from the course's {{ Str::lower($typeEnum->label()) }} template.</p>
                </div>
            @endif
        </div>

        {{-- ═══════════ Side ═══════════ --}}
        <div class="space-y-6">

            {{-- Student --}}
            <div class="{{ $card }} p-5">
                <div class="flex items-center gap-3">
                    <img src="{{ $profile?->avatarUrl() }}" alt="" class="w-12 h-12 rounded-xl object-cover bg-gray-100">
                    <div class="min-w-0">
                        @if($profile)
                            <a href="{{ route('admin.students.show', $profile) }}" class="text-sm font-semibold text-gray-900 hover:text-indigo-600 truncate block">{{ $profile->display_name }}</a>
                        @endif
                        <p class="text-xs font-mono text-gray-500">{{ $studentNo ?? '—' }}</p>
                    </div>
                </div>
                <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                    @foreach(['Serial' => $enrollment->serial_no, 'Roll' => $enrollment->roll_no, 'Reg.' => $enrollment->reg_no] as $k => $v)
                        <div class="rounded-lg bg-gray-50 px-2 py-2">
                            <dt class="text-[10px] uppercase tracking-wide text-gray-400">{{ $k }}</dt>
                            <dd class="text-xs font-mono text-gray-900 truncate">{{ $v ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="mt-3 text-xs text-gray-500 flex items-center gap-1.5">
                    <i class="bx bx-buildings"></i> {{ $enrollment->institute?->name ?? 'No institute' }}
                </p>
            </div>

            {{-- Status --}}
            <div class="{{ $card }} p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-gray-900">Status</h2>
                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $isNew ? 'bg-gray-100 text-gray-600 ring-gray-500/20' : $statusEnum->badgeClasses() }}">
                        {{ $isNew ? 'Not saved' : $statusEnum->label() }}
                    </span>
                </div>
                @if($certificate)
                    <dl class="text-xs space-y-1.5">
                        <div class="flex justify-between"><dt class="text-gray-500">Template</dt><dd class="text-gray-900 truncate ml-3">{{ $certificate->template?->name ?? '—' }}</dd></div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Template version</dt>
                            <dd class="font-mono text-gray-900">
                                {{ $templateVersion ?: '—' }}
                                @if($templateVersion !== ($certificate->template_version ?? '')) <span class="text-amber-600">(unsaved)</span> @endif
                                @if($templateVersion === $latestVersion) <span class="text-[10px] font-sans text-gray-400">latest</span> @endif
                            </dd>
                        </div>
                        @if($certificate->issued_at)
                            <div class="flex justify-between"><dt class="text-gray-500">Issued</dt><dd class="text-gray-900">{{ $certificate->issued_at->format('d M Y, h:i A') }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt class="text-gray-500">Last saved</dt><dd class="text-gray-900">{{ $certificate->updated_at?->diffForHumans() }}</dd></div>
                    </dl>
                @else
                    <p class="text-xs text-gray-400">Save a draft to keep your work, or issue the certificate when it is ready.</p>
                @endif
            </div>

            {{-- Old copies, from before certificates were edited in place --}}
            @if($this->versions->count() > 1)
                <div class="{{ $card }} p-5">
                    <h2 class="text-sm font-semibold text-gray-900">Earlier copies</h2>
                    <p class="text-[11px] text-gray-400 mb-3">Saved before certificates were edited in place.</p>
                    <ol class="relative border-l border-gray-200 ml-1.5 space-y-3">
                        @foreach($this->versions as $v)
                            <li class="ml-4" wire:key="ver-{{ $v->id }}">
                                <span class="absolute -left-1.5 mt-1.5 w-3 h-3 rounded-full ring-2 ring-white {{ $v->is_current ? 'bg-indigo-500' : 'bg-gray-300' }}"></span>
                                <a href="{{ route('admin.certificates.edit', $v) }}" class="block rounded-lg px-2 py-1 -mx-2 hover:bg-gray-50 {{ $certificate?->id === $v->id ? 'bg-gray-50' : '' }}">
                                    <span class="flex items-center gap-2 text-sm">
                                        <span class="font-mono text-gray-900">v{{ $v->version }}</span>
                                        <span class="inline-flex items-center rounded px-1.5 text-[10px] font-medium ring-1 ring-inset {{ $v->status->badgeClasses() }}">{{ $v->status->label() }}</span>
                                        @if($v->is_current) <span class="text-[10px] text-indigo-600 font-medium">current</span> @endif
                                    </span>
                                    <span class="text-[11px] text-gray-400">
                                        {{ $v->created_at?->format('d M Y') }}
                                        @if($v->issuer) · issued by {{ $v->issuer->name }} @elseif($v->creator) · by {{ $v->creator->name }} @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </div>
    </div>
</div>
