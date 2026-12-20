@php
    $input = 'w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500';
    $label = 'block text-xs font-medium text-gray-600 mb-1.5';
    $canManage = auth()->user()->can('course.manage');
@endphp
<div x-data x-init="$store.pageName = { name: 'Courses', slug: 'courses' }">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="flex items-center gap-2 text-sm text-gray-500">
            <span class="inline-flex items-center gap-1.5 rounded-lg bg-white border border-gray-200 px-3 py-1.5">
                <i class="bx bx-book-open text-indigo-500"></i> {{ number_format($totalCount) }} courses
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-lg bg-white border border-gray-200 px-3 py-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span> {{ number_format($activeCount) }} active
            </span>
        </div>
        <div class="flex items-center gap-2">
            @can('certificate_template.view')
                <a href="{{ route('admin.certificates.templates') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition">
                    <i class="bx bx-layout text-base"></i> Certificate templates
                </a>
            @endcan
            @if($canManage)
                <button type="button" wire:click="create"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition shadow-sm">
                    <i class="bx bx-plus text-base"></i> Add course
                </button>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        {{-- Toolbar --}}
        <div class="px-5 py-4 border-b border-gray-100">
            <div class="relative max-w-md">
                <i class="bx bx-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" wire:model.live.debounce.400ms="search" autocomplete="off" placeholder="Search courses…"
                    class="w-full pl-9 pr-3 py-2 text-sm rounded-xl border border-gray-300 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/40">
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide w-16">#</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Course</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Certificate templates</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wide">Certificates</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wide">Active</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($courses as $course)
                        <tr wire:key="course-{{ $course->id }}" class="hover:bg-gray-50/50 transition">
                            <td class="px-5 py-3 text-sm text-gray-400 font-mono tabular-nums">{{ str_pad($course->sort_order, 2, '0', STR_PAD_LEFT) }}</td>
                            <td class="px-5 py-3">
                                <p class="text-sm font-semibold text-gray-900">{{ $course->name }}</p>
                                @if($course->description)
                                    <p class="text-xs text-gray-400 truncate max-w-md">{{ $course->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse($course->certificateTemplates->sortBy(fn ($t) => array_search($t->type, \App\Enums\Certificate\Type::cases())) as $t)
                                        <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $t->is_active ? 'bg-indigo-50 text-indigo-700 ring-indigo-600/20' : 'bg-gray-50 text-gray-400 ring-gray-500/20 line-through' }}"
                                            title="{{ $t->is_active ? $t->name : $t->name . ' (inactive template)' }}">
                                            {{ Str::before($t->type->label(), ' Certificate') }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-gray-400">None assigned</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-5 py-3 text-center text-sm tabular-nums {{ $course->certificates_count ? 'text-gray-700' : 'text-gray-400' }}">
                                {{ number_format($course->certificates_count) }}
                            </td>
                            <td class="px-5 py-3 text-center">
                                <button type="button" @if($canManage) wire:click="toggleActive({{ $course->id }})" @else disabled @endif
                                    title="{{ $course->is_active ? 'Active' : 'Inactive' }}"
                                    class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors {{ $course->is_active ? 'bg-indigo-500' : 'bg-gray-300' }} disabled:cursor-not-allowed">
                                    <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform {{ $course->is_active ? 'translate-x-4.5' : 'translate-x-0.5' }}"></span>
                                </button>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                @if($canManage)
                                    <button type="button" wire:click="edit({{ $course->id }})" title="Edit"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:bg-indigo-50 hover:text-indigo-600 transition">
                                        <i class="bx bx-edit text-lg"></i>
                                    </button>
                                    <button type="button" title="Delete"
                                        @click="Swal.fire({
                                            title: 'Delete course?',
                                            text: @js($course->name . ' will be removed.'),
                                            icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', confirmButtonText: 'Delete'
                                        }).then(r => { if (r.isConfirmed) $wire.delete({{ $course->id }}) })"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:bg-red-50 hover:text-red-500 transition">
                                        <i class="bx bx-trash text-lg"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <div class="w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center">
                                        <i class="bx bx-book-open text-2xl text-gray-400"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-700">{{ $search ? 'No courses match your search' : 'No courses yet' }}</p>
                                        <p class="text-xs text-gray-400 mt-0.5">Courses hold the certificate templates students receive.</p>
                                    </div>
                                    @if($canManage && ! $search)
                                        <button type="button" wire:click="create"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition">
                                            Add first course
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($courses->hasPages())
            <div class="px-5 py-3 border-t border-gray-100">{{ $courses->links() }}</div>
        @endif
    </div>

    {{-- Add / edit modal --}}
    <div x-cloak x-data="{ open: @entangle('modal') }" x-show="open" x-transition.opacity
        @keydown.escape.window="open = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" role="dialog">
        <div class="w-full max-w-lg max-h-[90vh] bg-white rounded-2xl shadow-2xl overflow-y-auto" @click.outside="open = false">
            <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100">
                <div class="w-9 h-9 rounded-lg bg-indigo-100 flex items-center justify-center shrink-0">
                    <i class="bx bx-book-open text-lg text-indigo-600"></i>
                </div>
                <div class="flex-1">
                    <h2 class="text-base font-semibold text-gray-900">{{ $editingId ? 'Edit course' : 'Add course' }}</h2>
                    <p class="text-xs text-gray-400">Name as it should be printed on certificates</p>
                </div>
                <button @click="open = false" type="button" class="w-8 h-8 flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 transition">
                    <i class="bx bx-x text-xl"></i>
                </button>
            </div>

            <form wire:submit.prevent="save" class="px-6 py-5 space-y-4">
                <div>
                    <label class="{{ $label }}">Course name <span class="text-red-500">*</span></label>
                    <input wire:model="name" type="text" class="{{ $input }}" placeholder="e.g. 3G/4G ARC, MIG & 6G TIG WELDER" autocomplete="off">
                    @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $label }}">Description</label>
                    <textarea wire:model="description" rows="3" class="{{ $input }}" placeholder="Optional"></textarea>
                    @error('description') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $label }}">Display order</label>
                        <input wire:model="sort_order" type="number" min="0" class="{{ $input }}">
                        @error('sort_order') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex items-end">
                        <label class="inline-flex items-center gap-2 cursor-pointer pb-2.5">
                            <input wire:model="is_active" type="checkbox" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-sm text-gray-700">Active</span>
                        </label>
                    </div>
                </div>

                <div>
                    <p class="{{ $label }}">Certificates awarded</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        @foreach($templates as $t)
                            <label wire:key="ct-{{ $t->id }}" class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2.5 cursor-pointer has-[:checked]:border-indigo-300 has-[:checked]:bg-indigo-50/50">
                                <input wire:model="templateIds" type="checkbox" value="{{ $t->id }}" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm text-gray-700">{{ Str::before($t->type->label(), ' Certificate') }}</span>
                                @unless($t->is_active) <span class="text-[10px] text-gray-400">inactive</span> @endunless
                            </label>
                        @endforeach
                    </div>
                    <p class="text-[11px] text-gray-400 mt-1">Students of this course can get these certificates. Unticking one doesn't change certificates already made.</p>
                    @error('templateIds.*') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                    <button @click="open = false" type="button"
                        class="px-4 py-2 text-sm font-medium text-gray-600 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition inline-flex items-center gap-2 disabled:opacity-60">
                        <i class="bx bx-loader-alt animate-spin" wire:loading wire:target="save"></i>
                        {{ $editingId ? 'Save changes' : 'Add course' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
