@php
    use App\Support\Money;
    use App\Enums\Payment\TransactionType;
    $th = 'px-5 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide';
    $select = 'rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500';
    $paymentBadges = [
        'paid' => ['Paid', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
        'partial' => ['Partly paid', 'bg-amber-50 text-amber-700 ring-amber-600/20'],
        'unpaid' => ['Unpaid', 'bg-red-50 text-red-700 ring-red-600/20'],
        'closed' => ['Due closed', 'bg-gray-100 text-gray-700 ring-gray-500/20'],
    ];
    $isList = $tab === 'payments';
@endphp
<div x-data x-init="$store.pageName = { name: 'Payments', slug: 'payments' }">

    {{-- Shown only while the payment system is off (switched in Site Settings → Payments). --}}
    @unless($enabled)
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 flex flex-wrap items-center gap-4">
            <span class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                <i class="bx bx-power-off text-xl"></i>
            </span>
            <div class="flex-1 min-w-52">
                <p class="text-sm font-semibold text-gray-900">Payment system is off</p>
                <p class="text-xs text-gray-600">Fees and payments are hidden from students' pages and PDFs, and nothing can be collected. The records below are kept.</p>
            </div>
            @if($canSettings)
                <a href="{{ route('admin.site-settings', ['group' => 'payments']) }}"
                    class="inline-flex items-center gap-1.5 px-3 h-9 rounded-lg text-sm font-medium text-amber-800 bg-white border border-amber-300 hover:bg-amber-100 transition">
                    <i class="bx bx-cog text-base"></i> Payment settings
                </a>
            @endif
        </div>
    @endunless

    {{-- Summary --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        @foreach([
            ['Collected today', Money::format($stats['today_in']), 'In', 'bx-down-arrow-circle', 'bg-emerald-50 text-emerald-600'],
            ['Refunded today', Money::format($stats['today_out']), 'Out', 'bx-up-arrow-circle', 'bg-red-50 text-red-600'],
            ['Net this month', Money::format($stats['month_net']), 'In − out', 'bx-calendar', 'bg-sky-50 text-sky-600'],
            ['Total due', Money::format($stats['due']), number_format($stats['due_count']) . ' ' . Str::plural('enrollment', $stats['due_count']), 'bx-time-five', 'bg-amber-50 text-amber-600'],
            ['Refund payable', Money::format($stats['refund']), number_format($stats['refund_count']) . ' ' . Str::plural('enrollment', $stats['refund_count']), 'bx-revision', 'bg-violet-50 text-violet-600'],
        ] as [$statLabel, $statValue, $statHint, $statIcon, $statColor])
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $statColor }}"><i class="bx {{ $statIcon }} text-xl"></i></span>
                <div class="min-w-0">
                    <p class="text-xs text-gray-500">{{ $statLabel }}</p>
                    <p class="text-lg font-bold text-gray-900 truncate">{{ $statValue }}</p>
                    <p class="text-[11px] text-gray-400">{{ $statHint }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2 mb-4">
        @foreach([
            'payments' => ['Transactions', 'bx-receipt', null],
            'dues' => ['Dues', 'bx-time-five', $stats['due_count']],
            'refunds' => ['Refund payable', 'bx-revision', $stats['refund_count']],
        ] as $tabKey => [$tabLabel, $tabIcon, $tabCount])
            <button type="button" wire:click="setTab('{{ $tabKey }}')"
                class="inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-medium transition
                    {{ $tab === $tabKey ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50' }}">
                <i class="bx {{ $tabIcon }} text-base"></i> {{ $tabLabel }}
                @if($tabCount !== null)
                    <span class="text-xs rounded-full px-2 py-0.5 {{ $tab === $tabKey ? 'bg-indigo-100' : 'bg-gray-100' }}">{{ number_format($tabCount) }}</span>
                @endif
            </button>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        {{-- Toolbar --}}
        <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap items-center gap-3">
            <div class="relative w-full sm:flex-1 sm:min-w-52">
                <i class="bx bx-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" wire:model.live.debounce.400ms="search" autocomplete="off"
                    placeholder="{{ $isList ? 'Search trx no., reference, student name or student ID…' : 'Search student name, student ID, roll or reg…' }}"
                    class="w-full pl-9 pr-3 py-2 text-sm rounded-xl border border-gray-300 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
            </div>
            @if($isList)
                <select wire:model.live="type" class="{{ $select }}">
                    <option value="">All types</option>
                    @foreach($types as $t)
                        <option value="{{ $t->value }}">{{ $t->label() }}</option>
                    @endforeach
                </select>
                <select wire:model.live="method" class="{{ $select }}">
                    <option value="">All methods</option>
                    @foreach($methods as $m)
                        <option value="{{ $m->value }}">{{ $m->label() }}</option>
                    @endforeach
                </select>
                <div class="w-40"><x-date-input wire:model.live="from" placeholder="From" /></div>
                <div class="w-40"><x-date-input wire:model.live="to" placeholder="To" /></div>
                <label class="inline-flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                    <input type="checkbox" wire:model.live="voided" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    Voided
                </label>
            @endif
            @if($search || $type || $method || $from || $to || $voided)
                <button type="button" wire:click="clearFilters" class="text-sm text-gray-500 hover:text-gray-800 underline">Clear</button>
            @endif
        </div>

        @if($isList)
            <div class="px-5 py-2.5 border-b border-gray-100 bg-gray-50/40 text-sm text-gray-600 flex flex-wrap items-center justify-between gap-2">
                <span>{{ number_format($stats['filtered_count']) }} {{ Str::plural('transaction', $stats['filtered_count']) }}{{ $voided ? ' (voided)' : '' }}</span>
                <span class="flex flex-wrap gap-x-4">
                    @if(TransactionType::tryFrom($type))
                        <span>Total: <strong class="text-gray-900">{{ Money::format($stats['filtered_total']) }}</strong></span>
                    @else
                        <span>In: <strong class="text-emerald-700">{{ Money::format($stats['filtered_in']) }}</strong></span>
                        <span>Out: <strong class="text-red-700">{{ Money::format($stats['filtered_out']) }}</strong></span>
                        <span>Net: <strong class="text-gray-900">{{ Money::format($stats['filtered_in'] - $stats['filtered_out']) }}</strong></span>
                    @endif
                </span>
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/40">
                        @if($isList)
                            <th class="{{ $th }} text-left">Trx no.</th>
                            <th class="{{ $th }} text-left">Type</th>
                            <th class="{{ $th }} text-left">Student</th>
                            <th class="{{ $th }} text-left hidden md:table-cell">Course</th>
                            <th class="{{ $th }} text-left hidden lg:table-cell">Method</th>
                            <th class="{{ $th }} text-right">Amount</th>
                            <th class="{{ $th }}"></th>
                        @elseif($tab === 'dues')
                            <th class="{{ $th }} text-left">Student</th>
                            <th class="{{ $th }} text-left hidden md:table-cell">Course</th>
                            <th class="{{ $th }} text-right hidden sm:table-cell">Fees</th>
                            <th class="{{ $th }} text-right hidden sm:table-cell">Paid</th>
                            <th class="{{ $th }} text-right">Due</th>
                            <th class="{{ $th }}"></th>
                        @else
                            <th class="{{ $th }} text-left">Student</th>
                            <th class="{{ $th }} text-left hidden md:table-cell">Course</th>
                            <th class="{{ $th }} text-right hidden sm:table-cell">Paid</th>
                            <th class="{{ $th }} text-right hidden sm:table-cell">Requested</th>
                            <th class="{{ $th }} text-right">Refund payable</th>
                            <th class="{{ $th }}"></th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rows as $row)
                        @php
                            $enrollment = $isList ? $row->enrollment : $row;
                            $p = $enrollment?->student?->profile;
                            $courseName = $enrollment?->currentCertificates->first()?->course?->name;
                        @endphp
                        <tr wire:key="{{ $tab }}-{{ $row->id }}" class="hover:bg-gray-50/50 transition {{ $isList && $row->trashed() ? 'opacity-60' : '' }}">
                            @if($isList)
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <p class="text-sm font-mono text-gray-900 {{ $row->trashed() ? 'line-through' : '' }}">{{ $row->trx_no }}</p>
                                    <p class="text-xs text-gray-400">{{ $row->paid_on?->format('d M Y') }}@if($row->receiver) · {{ $row->receiver->name }}@endif</p>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $row->type->badgeClasses() }}">
                                        <i class="bx {{ $row->type->icon() }}"></i>{{ $row->type->label() }}
                                    </span>
                                    <span class="ml-1 rounded px-1 py-0.5 text-[10px] font-semibold uppercase {{ TransactionType::flowClasses($row->flow) }}">{{ $row->flow }}</span>
                                </td>
                            @endif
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
                            <td class="px-5 py-3 hidden md:table-cell">
                                <p class="text-sm text-gray-900 truncate max-w-64">{{ $courseName ?? 'Enrollment #' . $enrollment?->id }}</p>
                                <p class="text-xs text-gray-400 font-mono">
                                    {{ $enrollment?->roll_no ?: '' }}{{ $enrollment?->reg_no ? ' / ' . $enrollment->reg_no : '' }}
                                    @if(! $isList && $enrollment?->isCancelled())
                                        <span class="ml-1 font-sans inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-medium ring-1 ring-inset {{ $enrollment->status->badgeClasses() }}">{{ $enrollment->status->label() }}</span>
                                    @endif
                                </p>
                            </td>
                            @if($isList)
                                <td class="px-5 py-3 hidden lg:table-cell text-sm text-gray-600">
                                    @if($row->method)
                                        <span class="inline-flex items-center gap-1"><i class="bx {{ $row->method->icon() }} text-gray-400"></i>{{ $row->method->label() }}</span>
                                    @else
                                        <span class="text-gray-300">—</span>
                                    @endif
                                    @if($row->reference)<p class="text-xs text-gray-400 font-mono">{{ $row->reference }}</p>@endif
                                </td>
                                <td class="px-5 py-3 text-right text-sm font-semibold whitespace-nowrap {{ $row->flow === 'in' ? 'text-emerald-600' : ($row->flow === 'out' ? 'text-red-600' : 'text-gray-900') }}">
                                    {{ $row->flow === 'out' ? '−' : '' }}{{ Money::format($row->amount) }}
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.payments.receipt', [$row->id, 'preview' => 1]) }}" target="_blank" title="Print voucher"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition">
                                        <i class="bx bx-printer text-lg"></i>
                                    </a>
                                    <a href="{{ route('admin.payments.receipt', $row->id) }}" title="Download voucher"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-emerald-600 hover:bg-emerald-50 transition">
                                        <i class="bx bx-download text-lg"></i>
                                    </a>
                                </td>
                            @elseif($tab === 'dues')
                                @php $status = $row->paymentStatus(); @endphp
                                <td class="px-5 py-3 text-right text-sm text-gray-600 hidden sm:table-cell whitespace-nowrap">{{ Money::format($row->payable()) }}</td>
                                <td class="px-5 py-3 text-right text-sm text-emerald-600 hidden sm:table-cell whitespace-nowrap">{{ Money::format($row->paid()) }}</td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <p class="text-sm font-semibold text-red-600">{{ Money::format($row->due()) }}</p>
                                    @isset($paymentBadges[$status])
                                        <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $paymentBadges[$status][1] }}">{{ $paymentBadges[$status][0] }}</span>
                                    @endisset
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    @if($p)
                                        <a href="{{ route('admin.students.show', $p) }}" title="Open student to collect"
                                            class="inline-flex items-center gap-1.5 px-3 h-8 rounded-lg text-xs font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 transition">
                                            <i class="bx bx-wallet text-base"></i> Collect
                                        </a>
                                    @endif
                                </td>
                            @else
                                <td class="px-5 py-3 text-right text-sm text-emerald-600 hidden sm:table-cell whitespace-nowrap">{{ Money::format($row->paid()) }}</td>
                                <td class="px-5 py-3 text-right text-sm text-gray-600 hidden sm:table-cell whitespace-nowrap">
                                    {{ Money::format($row->refundRequested()) }}
                                    @if($row->refunded() > 0)<p class="text-[11px] text-gray-400">{{ Money::format($row->refunded()) }} refunded</p>@endif
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <p class="text-sm font-semibold text-amber-600">{{ Money::format($row->refundPayable()) }}</p>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    @if($p)
                                        <a href="{{ route('admin.students.show', $p) }}" title="Open student to pay the refund"
                                            class="inline-flex items-center gap-1.5 px-3 h-8 rounded-lg text-xs font-medium text-red-700 bg-red-50 hover:bg-red-100 transition">
                                            <i class="bx bx-undo text-base"></i> Pay refund
                                        </a>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        @php
                            [$emptyIcon, $emptyTitle, $emptyText] = match ($tab) {
                                'dues' => ['bx-check-circle', 'No dues', 'Every enrollment with a fee is fully paid or closed.'],
                                'refunds' => ['bx-check-circle', 'No refunds to pay', 'Refunds requested on cancelled enrollments show here until they are paid.'],
                                default => ['bx-receipt', 'No transactions found', 'Add a fee on an enrollment, then collect payments from the student\'s page.'],
                            };
                        @endphp
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <div class="w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center">
                                        <i class="bx {{ $emptyIcon }} text-2xl text-gray-400"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-gray-700">{{ $emptyTitle }}</p>
                                        <p class="text-xs text-gray-400 mt-0.5">{{ $emptyText }}</p>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($rows->hasPages())
            <div class="px-5 py-3 border-t border-gray-100">{{ $rows->links() }}</div>
        @endif
    </div>
</div>
