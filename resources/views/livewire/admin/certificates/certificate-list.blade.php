@php
    $typeIcons = ['test' => 'bx-clipboard', 'course' => 'bx-award', 'welder' => 'bx-wrench'];
    $total = $counts->sum();
    $pdf = app(\App\Services\CertificatePdf::class);
@endphp
<div x-data x-init="$store.pageName = { name: 'Certificates', slug: 'certificates' }">

    {{-- Status tabs --}}
    <div class="flex gap-2 overflow-x-auto pb-1 mb-4 -mx-1 px-1">
        <button type="button" wire:click="setStatus('')"
            class="shrink-0 inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-medium transition
                {{ $status === '' ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50' }}">
            All
            <span class="text-xs rounded-full px-2 py-0.5 {{ $status === '' ? 'bg-indigo-100' : 'bg-gray-100' }}">{{ number_format($total) }}</span>
        </button>
        @foreach($statuses as $s)
            <button type="button" wire:key="st-{{ $s->value }}" wire:click="setStatus('{{ $s->value }}')"
                class="shrink-0 inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-medium transition
                    {{ $status === $s->value ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50' }}">
                {{ $s->label() }}
                <span class="text-xs rounded-full px-2 py-0.5 {{ $status === $s->value ? 'bg-indigo-100' : 'bg-gray-100' }}">{{ number_format($counts[$s->value] ?? 0) }}</span>
            </button>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        {{-- Toolbar --}}
        <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap items-center gap-3">
            <div class="relative w-full sm:flex-1 sm:min-w-52">
                <i class="bx bx-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" wire:model.live.debounce.400ms="search" autocomplete="off"
                    placeholder="Search student name, student ID, roll, reg or serial…"
                    class="w-full pl-9 pr-3 py-2 text-sm rounded-xl border border-gray-300 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
            </div>
            <select wire:model.live="type" class="rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                <option value="">All types</option>
                @foreach($types as $t)
                    <option value="{{ $t->value }}">{{ $t->label() }}</option>
                @endforeach
            </select>
            <select wire:model.live="course" class="rounded-xl border border-gray-300 px-3 py-2 text-sm max-w-60 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                <option value="">All courses</option>
                @foreach($courses as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            @if($type || $course || $search)
                <button type="button" wire:click="clearFilters" class="text-sm text-gray-500 hover:text-gray-800 underline">Clear</button>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/40">
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Student</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Certificate</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide hidden md:table-cell">Roll / Reg.</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Status</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide hidden lg:table-cell">Updated</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($certificates as $cert)
                        @php $p = $cert->enrollment?->student?->profile; @endphp
                        <tr wire:key="c-{{ $cert->id }}" class="hover:bg-gray-50/50 transition">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $p?->avatarUrl() }}" alt="" class="w-9 h-9 rounded-full object-cover shrink-0 bg-gray-100">
                                    <div class="min-w-0">
                                        @if($p)
                                            <a href="{{ route('admin.students.show', $p) }}" class="text-sm font-semibold text-gray-900 hover:text-indigo-600 truncate block">{{ $p->display_name }}</a>
                                            <span class="text-xs font-mono text-gray-500">{{ $p->codeFor('student') }}</span>
                                        @else
                                            <span class="text-sm text-gray-400">Deleted student</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <p class="text-sm font-medium text-gray-900 inline-flex items-center gap-1.5">
                                    <i class="bx {{ $typeIcons[$cert->type->value] }} text-gray-400"></i>{{ $cert->type->label() }}
                                </p>
                                <p class="text-xs text-gray-400 truncate max-w-64">{{ $cert->course?->name ?? '—' }}</p>
                            </td>
                            <td class="px-5 py-3 hidden md:table-cell text-xs font-mono text-gray-600">
                                <div>{{ $cert->enrollment?->roll_no ?: '—' }}</div>
                                <div class="text-gray-400">{{ $cert->enrollment?->reg_no }}</div>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $cert->status->badgeClasses() }}">{{ $cert->status->label() }}</span>
                                <span class="ml-1 text-[11px] font-mono text-gray-400" title="Template version">{{ $cert->template_version }}</span>
                            </td>
                            <td class="px-5 py-3 hidden lg:table-cell text-xs text-gray-500">{{ $cert->updated_at?->diffForHumans() }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                @if($pdf->canRender($cert))
                                    <a href="{{ route('admin.certificates.pdf', $cert) }}"
                                        title="{{ $cert->status === \App\Enums\Certificate\Status::ISSUED ? 'Download PDF' : 'Download PDF (watermarked ' . Str::lower($cert->status->label()) . ')' }}"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg transition {{ $cert->status === \App\Enums\Certificate\Status::ISSUED ? 'text-emerald-600 hover:bg-emerald-50' : 'text-gray-400 hover:bg-gray-100 hover:text-gray-700' }}">
                                        <i class="bx bx-download text-lg"></i>
                                    </a>
                                @endif
                                <a href="{{ route('admin.certificates.edit', $cert) }}" title="Open"
                                    class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:bg-indigo-50 hover:text-indigo-600 transition">
                                    <i class="bx bx-chevron-right text-xl"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <div class="w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center">
                                        <i class="bx bx-badge-check text-2xl text-gray-400"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-700">No certificates found</p>
                                        <p class="text-xs text-gray-400 mt-0.5">Certificates are created from a student's enrollment.</p>
                                    </div>
                                    @can('student.view')
                                        <a href="{{ route('admin.students.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition">Go to students</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($certificates->hasPages())
            <div class="px-5 py-3 border-t border-gray-100">{{ $certificates->links() }}</div>
        @endif
    </div>
</div>
