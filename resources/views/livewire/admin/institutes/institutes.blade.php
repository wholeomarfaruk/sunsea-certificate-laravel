@php
    $input = 'w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500';
    $label = 'block text-xs font-medium text-gray-600 mb-1.5';
    $canManage = auth()->user()->can('institute.manage');
@endphp
<div x-data x-init="$store.pageName = { name: 'Institutes', slug: 'institutes' }">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <p class="text-sm text-gray-500">Training institutes whose name and code are printed on certificates.</p>
        @if($canManage)
            <button type="button" wire:click="create"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition shadow-sm">
                <i class="bx bx-plus text-base"></i> Add institute
            </button>
        @endif
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        <div class="px-5 py-4 border-b border-gray-100">
            <div class="relative max-w-md">
                <i class="bx bx-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" wire:model.live.debounce.400ms="search" autocomplete="off" placeholder="Search name, code or registration…"
                    class="w-full pl-9 pr-3 py-2 text-sm rounded-xl border border-gray-300 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/40">
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Institute</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Code</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide hidden md:table-cell">Registration / License</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wide">Enrollments</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wide">Active</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($institutes as $institute)
                        <tr wire:key="inst-{{ $institute->id }}" class="hover:bg-gray-50/50 transition">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if($institute->logo_id && ($logo = file_path($institute->logo_id, 'thumbnail')))
                                        <img src="{{ $logo }}" alt="" class="w-9 h-9 rounded-lg object-contain bg-gray-50 border border-gray-100 shrink-0">
                                    @else
                                        <span class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0"><i class="bx bx-buildings text-lg"></i></span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 truncate">{{ $institute->name }}</p>
                                        <p class="text-xs text-gray-400 truncate">{{ collect([$institute->phone, $institute->email])->filter()->implode(' · ') ?: '—' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                @if($institute->code)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono bg-gray-100 text-gray-700">{{ $institute->code }}</span>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 hidden md:table-cell text-xs text-gray-600">
                                <div>{{ $institute->registration_no ?: '—' }}</div>
                                <div class="text-gray-400">{{ $institute->license_no }}</div>
                            </td>
                            <td class="px-5 py-3 text-center text-sm tabular-nums {{ $institute->enrollments_count ? 'text-gray-700' : 'text-gray-400' }}">{{ number_format($institute->enrollments_count) }}</td>
                            <td class="px-5 py-3 text-center">
                                <button type="button" @if($canManage) wire:click="toggleActive({{ $institute->id }})" @else disabled @endif
                                    class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors {{ $institute->is_active ? 'bg-indigo-500' : 'bg-gray-300' }} disabled:cursor-not-allowed">
                                    <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform {{ $institute->is_active ? 'translate-x-4.5' : 'translate-x-0.5' }}"></span>
                                </button>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                @if($canManage)
                                    <button type="button" wire:click="edit({{ $institute->id }})" title="Edit"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:bg-indigo-50 hover:text-indigo-600 transition">
                                        <i class="bx bx-edit text-lg"></i>
                                    </button>
                                    <button type="button" title="Delete"
                                        @click="Swal.fire({
                                            title: 'Delete institute?',
                                            text: @js($institute->name . ' will be removed.'),
                                            icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', confirmButtonText: 'Delete'
                                        }).then(r => { if (r.isConfirmed) $wire.delete({{ $institute->id }}) })"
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
                                        <i class="bx bx-buildings text-2xl text-gray-400"></i>
                                    </div>
                                    <p class="text-sm font-semibold text-gray-700">{{ $search ? 'No institutes match your search' : 'No institutes yet' }}</p>
                                    @if($canManage && ! $search)
                                        <button type="button" wire:click="create"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition">
                                            Add first institute
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($institutes->hasPages())
            <div class="px-5 py-3 border-t border-gray-100">{{ $institutes->links() }}</div>
        @endif
    </div>

    {{-- Add / edit modal --}}
    <div x-cloak x-data="{ open: @entangle('modal') }" x-show="open" x-transition.opacity
        @keydown.escape.window="open = false"
        class="fixed inset-0 z-40 flex items-center justify-center bg-black/60 p-4" role="dialog">
        <div class="w-full max-w-2xl max-h-[90vh] bg-white rounded-2xl shadow-2xl overflow-y-auto">
            <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100">
                <div class="w-9 h-9 rounded-lg bg-indigo-100 flex items-center justify-center shrink-0">
                    <i class="bx bx-buildings text-lg text-indigo-600"></i>
                </div>
                <div class="flex-1">
                    <h2 class="text-base font-semibold text-gray-900">{{ $editingId ? 'Edit institute' : 'Add institute' }}</h2>
                    <p class="text-xs text-gray-400">Used on enrollments and printed on certificates</p>
                </div>
                <button @click="open = false" type="button" class="w-8 h-8 flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 transition">
                    <i class="bx bx-x text-xl"></i>
                </button>
            </div>

            <form wire:submit.prevent="save" class="px-6 py-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label class="{{ $label }}">Institute name <span class="text-red-500">*</span></label>
                        <input wire:model="name" type="text" class="{{ $input }}" placeholder="e.g. Sunsea Technical Training Centre" autocomplete="off">
                        @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Code</label>
                        <input wire:model="code" type="text" class="{{ $input }} font-mono" placeholder="1167" autocomplete="off">
                        @error('code') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Registration no.</label>
                        <input wire:model="registration_no" type="text" class="{{ $input }}" autocomplete="off">
                        @error('registration_no') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">License no.</label>
                        <input wire:model="license_no" type="text" class="{{ $input }}" autocomplete="off">
                        @error('license_no') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Phone</label>
                        <input wire:model="phone" type="text" class="{{ $input }}" autocomplete="off">
                        @error('phone') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-3">
                        <label class="{{ $label }}">Email</label>
                        <input wire:model="email" type="email" class="{{ $input }}" autocomplete="off">
                        @error('email') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-3">
                        <label class="{{ $label }}">Address</label>
                        <textarea wire:model="address" rows="2" class="{{ $input }}"></textarea>
                        @error('address') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                    <x-media-picker-field field="logo_id" :value="$logo_id" label="Logo" type="image" placeholder="Select logo" />
                    <label class="inline-flex items-center gap-2 cursor-pointer sm:mt-7">
                        <input wire:model="is_active" type="checkbox" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="text-sm text-gray-700">Active — available for new enrollments</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                    <button @click="open = false" type="button"
                        class="px-4 py-2 text-sm font-medium text-gray-600 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition inline-flex items-center gap-2 disabled:opacity-60">
                        <i class="bx bx-loader-alt animate-spin" wire:loading wire:target="save"></i>
                        {{ $editingId ? 'Save changes' : 'Add institute' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
