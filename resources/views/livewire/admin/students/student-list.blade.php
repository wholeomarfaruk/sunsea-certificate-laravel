<div x-data x-init="$store.pageName = { name: 'Students', slug: 'students' }">

    {{-- Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach([
            ['label' => 'Students', 'value' => $stats['students'], 'icon' => 'bx-user', 'color' => 'bg-indigo-50 text-indigo-600'],
            ['label' => 'Enrollments', 'value' => $stats['enrollments'], 'icon' => 'bx-book-bookmark', 'color' => 'bg-sky-50 text-sky-600'],
            ['label' => 'Issued certificates', 'value' => $stats['issued'], 'icon' => 'bx-badge-check', 'color' => 'bg-emerald-50 text-emerald-600'],
            ['label' => 'Drafts', 'value' => $stats['drafts'], 'icon' => 'bx-edit-alt', 'color' => 'bg-amber-50 text-amber-600'],
        ] as $stat)
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 flex items-center gap-3">
                <span class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 {{ $stat['color'] }}">
                    <i class="bx {{ $stat['icon'] }} text-xl"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-2xl font-bold text-gray-900 tabular-nums leading-tight">{{ number_format($stat['value']) }}</p>
                    <p class="text-xs text-gray-500 truncate">{{ $stat['label'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        {{-- Toolbar --}}
        <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap items-center gap-3">
            <div class="relative w-full sm:flex-1 sm:min-w-52">
                <i class="bx bx-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" wire:model.live.debounce.400ms="search" autocomplete="off"
                    placeholder="Search name, student ID, phone, NID, passport, roll or reg…"
                    class="w-full pl-9 pr-3 py-2 text-sm rounded-xl border border-gray-300 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
            </div>
            <select wire:model.live="status" class="rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                <option value="">All statuses</option>
                @foreach($statuses as $s)
                    <option value="{{ $s->value }}">{{ $s->label() }}</option>
                @endforeach
            </select>
            @can('student.delete')
                <button type="button" wire:click="$toggle('trashed')"
                    class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-sm transition {{ $trashed ? 'border-red-300 bg-red-50 text-red-700' : 'border-gray-300 text-gray-600 hover:bg-gray-50' }}">
                    <i class="bx bx-trash"></i> Trash
                    @if($trashedCount) <span class="text-xs">({{ $trashedCount }})</span> @endif
                </button>
            @endcan
            @if($search || $status || $trashed)
                <button type="button" wire:click="clearFilters" class="text-sm text-gray-500 hover:text-gray-800 underline">Clear</button>
            @endif
            @can('student.create')
                <a href="{{ route('admin.students.create') }}"
                    class="sm:ml-auto inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition shadow-sm">
                    <i class="bx bx-plus text-base"></i> Add student
                </a>
            @endcan
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/40">
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Student</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide hidden lg:table-cell">Father's name</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide hidden md:table-cell">Contact</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wide">Enrollments</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wide hidden sm:table-cell">Certificates</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($students as $profile)
                        @php $studentNo = $profile->codeFor('student'); @endphp
                        <tr wire:key="s-{{ $profile->id }}" class="hover:bg-gray-50/50 transition">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $profile->avatarUrl() }}" alt="" class="w-10 h-10 rounded-full object-cover shrink-0 bg-gray-100">
                                    <div class="min-w-0">
                                        @if(! $trashed)
                                            <a href="{{ route('admin.students.show', $profile) }}" class="text-sm font-semibold text-gray-900 hover:text-indigo-600 truncate block">{{ $profile->display_name }}</a>
                                        @else
                                            <span class="text-sm font-semibold text-gray-900 truncate block">{{ $profile->display_name }}</span>
                                        @endif
                                        <span class="text-xs font-mono text-gray-500">{{ $studentNo ?? '—' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3 hidden lg:table-cell text-sm text-gray-600">{{ $profile->student?->father_name ?: '—' }}</td>
                            <td class="px-5 py-3 hidden md:table-cell">
                                <div class="text-sm text-gray-700">{{ $profile->fullPhone() ?: '—' }}</div>
                                <div class="text-xs text-gray-400 truncate max-w-48">{{ $profile->email }}</div>
                            </td>
                            <td class="px-5 py-3 text-center text-sm tabular-nums {{ $profile->student?->enrollments_count ? 'text-gray-700' : 'text-gray-400' }}">
                                {{ $profile->student?->enrollments_count ?? 0 }}
                            </td>
                            <td class="px-5 py-3 text-center text-sm tabular-nums hidden sm:table-cell {{ $profile->student?->certificates_count ? 'text-gray-700' : 'text-gray-400' }}">
                                {{ $profile->student?->certificates_count ?? 0 }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $profile->status?->badgeClasses() }}">
                                    {{ $profile->status?->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                @if($trashed)
                                    @can('student.delete')
                                        <button type="button" wire:click="restore('{{ $profile->uuid }}')" title="Restore"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:bg-emerald-50 hover:text-emerald-600 transition">
                                            <i class="bx bx-undo text-lg"></i>
                                        </button>
                                    @endcan
                                @else
                                    <a href="{{ route('admin.students.show', $profile) }}" title="View"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:bg-indigo-50 hover:text-indigo-600 transition">
                                        <i class="bx bx-show text-lg"></i>
                                    </a>
                                    @can('student.edit')
                                        <a href="{{ route('admin.students.edit', $profile) }}" title="Edit"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:bg-indigo-50 hover:text-indigo-600 transition">
                                            <i class="bx bx-edit text-lg"></i>
                                        </a>
                                    @endcan
                                    @can('student.delete')
                                        <button type="button" title="Move to trash"
                                            @click="Swal.fire({
                                                title: 'Move to trash?',
                                                text: @js($profile->display_name . ' will be moved to trash. Enrollments and certificates are kept.'),
                                                icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', confirmButtonText: 'Move to trash'
                                            }).then(r => { if (r.isConfirmed) $wire.delete('{{ $profile->uuid }}') })"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:bg-red-50 hover:text-red-500 transition">
                                            <i class="bx bx-trash text-lg"></i>
                                        </button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <div class="w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center">
                                        <i class="bx bx-user text-2xl text-gray-400"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-700">{{ $trashed ? 'Trash is empty' : 'No students found' }}</p>
                                        <p class="text-xs text-gray-400 mt-0.5">{{ $search || $status ? 'Try changing the filters.' : 'Students you add will appear here.' }}</p>
                                    </div>
                                    @if(! $trashed && ! $search)
                                        @can('student.create')
                                            <a href="{{ route('admin.students.create') }}"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition">
                                                Add student
                                            </a>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($students->hasPages())
            <div class="px-5 py-3 border-t border-gray-100">{{ $students->links() }}</div>
        @endif
    </div>
</div>
