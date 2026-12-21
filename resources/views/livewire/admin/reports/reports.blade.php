@php
    $th = 'px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide whitespace-nowrap';
    $select = 'rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500';
    $hasFilters = $from !== '' || $to !== '' || $institute !== '' || $course !== '' || $type !== '' || $status !== '';
@endphp
<div x-data x-init="$store.pageName = { name: 'Reports', slug: 'reports' }">

    <div class="flex flex-col lg:flex-row gap-6">

        {{-- Report list --}}
        <aside class="lg:w-64 shrink-0">
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-2 lg:sticky lg:top-4">
                <p class="px-3 pt-2 pb-1 text-[11px] uppercase tracking-wide text-gray-400">Reports</p>
                <nav class="flex lg:flex-col gap-1 overflow-x-auto">
                    @foreach($reports as $key => [$label, $icon])
                        <button type="button" wire:click="setReport('{{ $key }}')"
                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-left whitespace-nowrap transition
                                {{ $report === $key ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                            <i class="bx {{ $icon }} text-lg leading-none"></i> {{ $label }}
                        </button>
                    @endforeach
                </nav>
            </div>
        </aside>

        <div class="flex-1 min-w-0 space-y-5">

            {{-- Title + export --}}
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-lg font-semibold text-gray-900">{{ $meta[0] }}</h2>
                    <p class="text-sm text-gray-500">{{ $meta[2] }}</p>
                </div>
                <a href="{{ $exportUrl }}"
                    class="inline-flex items-center gap-1.5 px-3 h-9 rounded-lg text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 transition">
                    <i class="bx bx-download text-base"></i> Export CSV
                </a>
            </div>

            {{-- Filters --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 space-y-3">
                <div class="flex flex-wrap items-center gap-3">
                    @if(in_array('period', $uses, true))
                        <div class="w-40"><x-date-input wire:model.live="from" placeholder="From" /></div>
                        <span class="text-gray-400 text-sm">to</span>
                        <div class="w-40"><x-date-input wire:model.live="to" placeholder="To" /></div>
                    @endif
                    @if(in_array('institute', $uses, true) && $institutes->count() > 1)
                        <select wire:model.live="institute" class="{{ $select }}">
                            <option value="">All institutes</option>
                            @foreach($institutes as $i)
                                <option value="{{ $i->id }}">{{ $i->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    @if(in_array('course', $uses, true))
                        <select wire:model.live="course" class="{{ $select }} max-w-60">
                            <option value="">All courses</option>
                            @foreach($courses as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    @if(in_array('type', $uses, true))
                        <select wire:model.live="type" class="{{ $select }}">
                            <option value="">{{ $report === 'pending' ? 'Test & Course' : 'All certificate types' }}</option>
                            @foreach($types as $t)
                                <option value="{{ $t->value }}">{{ $t->label() }}</option>
                            @endforeach
                        </select>
                    @endif
                    @if(in_array('status', $uses, true))
                        <select wire:model.live="status" class="{{ $select }}">
                            <option value="">All statuses</option>
                            @foreach($statuses as $s)
                                <option value="{{ $s->value }}">{{ $s->label() }}</option>
                            @endforeach
                        </select>
                    @endif
                    @if($hasFilters)
                        <button type="button" wire:click="clearFilters" class="text-sm text-gray-500 hover:text-gray-800 inline-flex items-center gap-1">
                            <i class="bx bx-x text-base"></i> Clear
                        </button>
                    @endif
                </div>
                @if(in_array('period', $uses, true))
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="text-gray-400">Quick:</span>
                        @foreach(['this_month' => 'This month', 'last_month' => 'Last month', 'last_30' => 'Last 30 days', 'this_year' => 'This year', 'all' => 'All time'] as $pKey => $pLabel)
                            <button type="button" wire:click="setPeriod('{{ $pKey }}')"
                                class="rounded-full border border-gray-200 px-2.5 py-1 text-gray-600 hover:bg-gray-50">{{ $pLabel }}</button>
                        @endforeach
                        <span class="ml-auto text-gray-500" wire:loading.remove>{{ $filterText }}</span>
                        <span class="ml-auto text-indigo-600" wire:loading><i class="bx bx-loader-alt bx-spin"></i> Loading…</span>
                    </div>
                @endif
            </div>

            {{-- Tiles --}}
            <div class="grid grid-cols-2 xl:grid-cols-4 gap-4" wire:loading.class="opacity-60">
                @foreach($data['tiles'] as [$tLabel, $tValue, $tIcon, $tColor])
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $tColor }}"><i class="bx {{ $tIcon }} text-xl"></i></span>
                        <div class="min-w-0">
                            <p class="text-xs text-gray-500">{{ $tLabel }}</p>
                            <p class="text-lg font-bold text-gray-900 truncate">{{ $tValue }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Tables --}}
            @foreach($data['tables'] as $table)
                @php
                    $rows = isset($table['paginator']) ? $table['paginator']->items() : $table['rows'];
                    $numeric = $table['numeric'] ?? [];
                @endphp
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden" wire:loading.class="opacity-60">
                    <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between gap-3">
                        <h3 class="text-sm font-semibold text-gray-800">{{ $table['title'] }}</h3>
                        <span class="text-xs text-gray-400 shrink-0">{{ number_format(count($table['rows'])) }} {{ Str::plural('row', count($table['rows'])) }}</span>
                    </div>
                    @if(empty($table['rows']))
                        <div class="px-4 py-12 text-center text-sm text-gray-400">
                            <i class="bx bx-folder-open text-3xl block mb-1"></i> Nothing to show for these filters.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50 border-b border-gray-100">
                                    <tr>
                                        @foreach($table['columns'] as $key => $label)
                                            <th class="{{ $th }} {{ in_array($key, $numeric, true) ? 'text-right' : 'text-left' }}">{{ $label }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($rows as $row)
                                        <tr class="hover:bg-gray-50/60">
                                            @foreach($table['columns'] as $key => $label)
                                                <td class="px-4 py-2.5 whitespace-nowrap {{ in_array($key, $numeric, true) ? 'text-right tabular-nums text-gray-800' : 'text-gray-700' }} {{ $key === 'name' ? 'font-medium text-gray-900' : '' }}">{{ $row[$key] ?? '' }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                                @if($table['totals'] ?? null)
                                    <tfoot class="bg-gray-50 border-t border-gray-200 font-semibold text-gray-900">
                                        <tr>
                                            @foreach($table['columns'] as $key => $label)
                                                <td class="px-4 py-2.5 whitespace-nowrap {{ in_array($key, $numeric, true) ? 'text-right tabular-nums' : '' }}">{{ $table['totals'][$key] ?? '' }}</td>
                                            @endforeach
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                        @if(isset($table['paginator']) && $table['paginator']->hasPages())
                            <div class="px-4 py-3 border-t border-gray-100">{{ $table['paginator']->links() }}</div>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
