@php
    $canManage = auth()->user()->can('certificate_template.manage');
    $typeIcons = ['test' => 'bx-clipboard', 'course' => 'bx-award', 'welder' => 'bx-wrench'];
@endphp
<div x-data x-init="$store.pageName = { name: 'Certificate Templates', slug: 'certificate-templates' }">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <p class="text-sm text-gray-500 max-w-2xl">
            Each template's design (background, fields, PDF layout and versions) is set by developers.
            Here you fill in its settings; on the Courses page you choose which courses award it.
        </p>
        @can('course.view')
            <a href="{{ route('admin.courses') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition">
                <i class="bx bx-book-open text-base"></i> Assign to courses
            </a>
        @endcan
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach($templates as $template)
            @php
                $type = $template->type;
                $latest = \App\Support\CertificateSchema::latest($type);
                $background = \App\Support\CertificateSchema::background($type);
            @endphp
            <div wire:key="tpl-{{ $template->id }}" class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden flex flex-col {{ $template->is_active ? '' : 'opacity-75' }}">
                <a href="{{ route('admin.certificates.templates.edit', $template) }}" class="bg-gray-100 p-4 h-48 flex items-center justify-center">
                    @if($background)
                        <img src="{{ asset($background) }}" alt="" loading="lazy" class="max-h-40 w-auto rounded shadow-sm bg-white">
                    @else
                        <i class="bx bx-image text-4xl text-gray-300"></i>
                    @endif
                </a>
                <div class="p-4 flex-1 flex flex-col gap-3">
                    <div class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 {{ $template->is_active ? 'bg-indigo-50 text-indigo-600' : 'bg-gray-100 text-gray-400' }}">
                            <i class="bx {{ $typeIcons[$type->value] ?? 'bx-file' }} text-lg"></i>
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-gray-900 truncate">{{ $template->name }}</p>
                            <p class="text-[11px] text-gray-400">
                                <span class="font-mono">{{ $latest ?? '—' }}</span> latest ·
                                {{ number_format($template->certificates_count) }} {{ Str::plural('certificate', $template->certificates_count) }}
                            </p>
                        </div>
                        @if($canManage)
                            <button type="button" wire:click="toggleActive({{ $template->id }})" title="{{ $template->is_active ? 'Deactivate' : 'Activate' }}"
                                class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors shrink-0 {{ $template->is_active ? 'bg-indigo-500' : 'bg-gray-300' }}">
                                <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform {{ $template->is_active ? 'translate-x-4.5' : 'translate-x-0.5' }}"></span>
                            </button>
                        @endif
                    </div>

                    <div>
                        @php
                            // Show a few courses; the rest as a "+N more" count (names on hover).
                            $shownCourses = $template->courses->take(3);
                            $moreCourses = $template->courses->slice(3);
                        @endphp
                        <p class="text-[11px] uppercase tracking-wide text-gray-400 mb-1">Courses ({{ $template->courses->count() }})</p>
                        <div class="flex flex-wrap gap-1">
                            @forelse($shownCourses as $course)
                                <span class="inline-flex max-w-full truncate rounded-md bg-gray-100 px-2 py-0.5 text-xs {{ $course->is_active ? 'text-gray-700' : 'line-through text-gray-400' }}">{{ $course->name }}</span>
                            @empty
                                <span class="text-xs text-gray-400">Not assigned to any course yet</span>
                            @endforelse
                            @if($moreCourses->isNotEmpty())
                                <span title="{{ $moreCourses->pluck('name')->implode(', ') }}"
                                      class="inline-flex cursor-help rounded-md bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">+{{ $moreCourses->count() }} more</span>
                            @endif
                        </div>
                    </div>

                    <a href="{{ route('admin.certificates.templates.edit', $template) }}"
                        class="mt-auto inline-flex items-center justify-center gap-1.5 rounded-xl border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        <i class="bx {{ $canManage ? 'bx-cog' : 'bx-show' }}"></i> {{ $canManage ? 'Settings' : 'View' }}
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</div>
