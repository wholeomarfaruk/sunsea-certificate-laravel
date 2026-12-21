@php
    $input = 'w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500';
    $label = 'block text-xs font-medium text-gray-600 mb-1.5';
    $card  = 'bg-white rounded-2xl border border-gray-200 shadow-sm';
    $canEdit = auth()->user()->can('student.edit');
    $canCertificate = auth()->user()->can('certificate.edit');
    $canPdf = auth()->user()->can('certificate.view');
    // Fees and payments show only while the payment system is on (Admin → Payments).
    $canViewPayments = $paymentsEnabled && auth()->user()->can('payment.view');
    $canCollect = $paymentsEnabled && auth()->user()->can('payment.collect');
    $canVoidPayment = $paymentsEnabled && auth()->user()->can('payment.delete');
    $paymentBadges = [
        'paid' => ['Paid', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
        'partial' => ['Partly paid', 'bg-amber-50 text-amber-700 ring-amber-600/20'],
        'unpaid' => ['Unpaid', 'bg-red-50 text-red-700 ring-red-600/20'],
        'closed' => ['Due closed', 'bg-gray-100 text-gray-700 ring-gray-500/20'],
    ];
    $T = \App\Enums\Payment\TransactionType::class;
    $txButton = 'inline-flex items-center gap-1.5 px-3 h-8 rounded-lg text-xs font-medium transition';
    $pdf = app(\App\Services\CertificatePdf::class);
    $typeIcons = ['test' => 'bx-clipboard', 'course' => 'bx-award', 'welder' => 'bx-wrench'];
@endphp
<div x-data x-init="$store.pageName = { name: @js($profile->display_name), slug: 'students' }">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <a href="{{ route('admin.students.index') }}" class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-gray-800">
            <i class="bx bx-arrow-back"></i> Back to students
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.students.pdf', [$profile, 'preview' => 1]) }}" target="_blank" title="Open the student details PDF in a new tab"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition">
                <i class="bx bx-show text-base"></i> Preview
            </a>
            <a href="{{ route('admin.students.pdf', $profile) }}" title="Student details with enrollments and certificates"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition">
                <i class="bx bx-download text-base"></i> Download PDF
            </a>
        @if($canEdit)
            <a href="{{ route('admin.students.edit', $profile) }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition">
                <i class="bx bx-edit text-base"></i> Edit student
            </a>
        @endif
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- ═══════════ Profile card ═══════════ --}}
        <div class="space-y-6">
            <div class="{{ $card }} overflow-hidden">
                <div class="h-20 bg-gradient-to-r from-indigo-500 to-sky-500"></div>
                <div class="px-5 pb-5 -mt-10">
                    <img src="{{ $profile->avatarUrl() }}" alt="" class="w-20 h-20 rounded-2xl object-cover ring-4 ring-white bg-gray-100 shadow-sm">
                    <h1 class="mt-3 text-lg font-bold text-gray-900 leading-tight">{{ $profile->display_name }}</h1>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1 rounded-md bg-gray-100 px-2 py-0.5 text-xs font-mono text-gray-700">
                            <i class="bx bx-id-card"></i> {{ $studentNo ?? '—' }}
                        </span>
                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $profile->status?->badgeClasses() }}">
                            {{ $profile->status?->label() }}
                        </span>
                    </div>
                </div>

                <dl class="border-t border-gray-100 divide-y divide-gray-100 text-sm">
                    @foreach([
                        ["Father's name", $student?->father_name],
                        ["Mother's name", $student?->mother_name],
                        ['Date of birth', $profile->date_of_birth?->format('d M Y')],
                        ['Gender', $profile->gender ? Str::headline($profile->gender) : null],
                        ['Phone', $profile->fullPhone()],
                        ['Emergency contact', $student?->emergency_phone],
                        ['Email', $profile->email],
                        ['Address', $profile->address_line_1],
                    ] as [$term, $value])
                        <div class="flex gap-3 px-5 py-2.5">
                            <dt class="w-36 shrink-0 text-gray-500">{{ $term }}</dt>
                            <dd class="flex-1 min-w-0 text-gray-900 break-words">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="{{ $card }} p-5">
                <h2 class="text-sm font-semibold text-gray-900 mb-3">Identity documents</h2>
                <div class="space-y-2">
                    @foreach([
                        ['NID', $student?->nid_number, 'bx-id-card'],
                        ['Passport', $student?->passport_number, 'bx-world'],
                        ['Birth certificate', $student?->birth_certificate_number, 'bx-file'],
                    ] as [$docLabel, $docValue, $docIcon])
                        <div class="flex items-center gap-3 rounded-xl border border-gray-100 px-3 py-2">
                            <i class="bx {{ $docIcon }} text-lg text-gray-400"></i>
                            <span class="text-xs text-gray-500 w-28">{{ $docLabel }}</span>
                            <span class="text-sm font-mono {{ $docValue ? 'text-gray-900' : 'text-gray-300' }}">{{ $docValue ?: 'Not provided' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ═══════════ Enrollments ═══════════ --}}
        <div class="xl:col-span-2 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">Enrollments</h2>
                    <p class="text-xs text-gray-400">Roll, registration and serial numbers, with the certificates of each enrollment.</p>
                </div>
                @if($canEdit)
                    <button type="button" wire:click="addEnrollment"
                        class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition shadow-sm">
                        <i class="bx bx-plus text-base"></i> Add enrollment
                    </button>
                @endif
            </div>

            @forelse($enrollments as $enrollment)
                <div wire:key="enr-{{ $enrollment->id }}" class="{{ $card }}">
                    {{-- Enrollment header --}}
                    <div class="flex flex-wrap items-start gap-4 px-5 py-4 border-b border-gray-100">
                        <span class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                            <i class="bx bx-book-bookmark text-xl"></i>
                        </span>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-gray-900">
                                    {{ $enrollment->course?->name ?? $enrollment->currentCertificates->first()?->course?->name ?? 'Enrollment #' . $enrollment->id }}
                                </p>
                                <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $enrollment->status?->badgeClasses() }}">
                                    {{ $enrollment->status?->label() }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5">
                                {{ $enrollment->institute?->name ?? 'No institute' }}
                                @if($enrollment->institute?->code) <span class="font-mono">({{ $enrollment->institute->code }})</span> @endif
                                @if($enrollment->start_date || $enrollment->end_date)
                                    · {{ $enrollment->start_date?->format('d M Y') ?? '…' }} – {{ $enrollment->end_date?->format('d M Y') ?? '…' }}
                                @endif
                            </p>
                        </div>
                        @php
                            $printable = $canPdf
                                ? $enrollment->currentCertificates->filter(fn ($c) => $c->status === \App\Enums\Certificate\Status::ISSUED && $pdf->canRender($c))
                                : collect();
                        @endphp
                        <div class="flex items-center gap-1">
                            @if($printable->count() > 1)
                                <a href="{{ route('admin.certificates.enrollment.pdf', $enrollment->id) }}" title="Download all issued certificates in one PDF"
                                    class="inline-flex items-center gap-1.5 px-3 h-8 rounded-lg text-xs font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 transition">
                                    <i class="bx bx-download text-base"></i> Download all
                                </a>
                            @endif
                            @if($canEdit)
                                <button type="button" wire:click="editEnrollment({{ $enrollment->id }})" title="Edit enrollment"
                                    class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:bg-indigo-50 hover:text-indigo-600 transition">
                                    <i class="bx bx-edit text-lg"></i>
                                </button>
                            @endif
                            @can('enrollment.delete')
                                @php
                                    $linked = array_filter([
                                        $enrollment->certificates_count ? $enrollment->certificates_count . ' certificate(s)' : null,
                                        $enrollment->transactions->count() ? $enrollment->transactions->count() . ' transaction(s)' : null,
                                    ]);
                                @endphp
                                <button type="button" title="Delete enrollment"
                                    @click="Swal.fire({
                                        title: 'Delete enrollment?',
                                        text: @js($linked ? 'Its ' . implode(' and ', $linked) . ' will be deleted too. They will leave dues, reports and certificate verification.' : 'This enrollment will be deleted.'),
                                        icon: 'warning', showCancelButton: true,
                                        confirmButtonColor: '#ef4444', confirmButtonText: 'Delete'
                                    }).then(r => { if (r.isConfirmed) $wire.deleteEnrollment({{ $enrollment->id }}) })"
                                    class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:bg-red-50 hover:text-red-500 transition">
                                    <i class="bx bx-trash text-lg"></i>
                                </button>
                            @endcan
                        </div>
                    </div>

                    {{-- Numbers --}}
                    <div class="grid grid-cols-3 divide-x divide-gray-100 border-b border-gray-100">
                        @foreach(['Serial no.' => $enrollment->serial_no, 'Roll no.' => $enrollment->roll_no, 'Reg. no.' => $enrollment->reg_no] as $numLabel => $numValue)
                            <div class="px-5 py-3">
                                <p class="text-[11px] uppercase tracking-wide text-gray-400">{{ $numLabel }}</p>
                                <p class="text-sm font-mono {{ $numValue ? 'text-gray-900' : 'text-gray-300' }}">{{ $numValue ?: '—' }}</p>
                            </div>
                        @endforeach
                    </div>

                    {{-- Fees, payments & refunds --}}
                    @php
                        $feeTotal = $enrollment->feeTotal();
                        $discountTotal = $enrollment->discountTotal();
                        $payable = $enrollment->payable();
                        $paidAmount = $enrollment->paid();
                        $closedAmount = $enrollment->closedAmount();
                        $dueAmount = $enrollment->due();
                        $refundRequested = $enrollment->refundRequested();
                        $refundPayable = $enrollment->refundPayable();
                        $paymentStatus = $enrollment->paymentStatus();
                        $cancelled = $enrollment->isCancelled();
                        $transactions = $enrollment->transactions;
                    @endphp
                    @if($canViewPayments)
                    <div x-data="{ showPayments: false }" class="px-5 py-4 border-b border-gray-100">
                        @if($feeTotal <= 0 && $transactions->isEmpty())
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-xs text-gray-400 flex items-center gap-1.5"><i class="bx bx-wallet text-base"></i> No fee set for this enrollment.</p>
                                @if($canCollect && ! $cancelled)
                                    <button type="button" wire:click="openTransaction({{ $enrollment->id }}, 'course_fee')"
                                        class="text-xs font-medium text-indigo-600 hover:underline">Add course fee</button>
                                @endif
                            </div>
                        @else
                            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                                <div>
                                    <p class="text-[11px] uppercase tracking-wide text-gray-400">Fees</p>
                                    <p class="text-sm font-semibold text-gray-900">{{ \App\Support\Money::format($payable) }}</p>
                                    @if($discountTotal > 0)
                                        <p class="text-[11px] text-gray-400">{{ \App\Support\Money::format($feeTotal) }} − {{ \App\Support\Money::format($discountTotal) }} discount</p>
                                    @endif
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-wide text-gray-400">Paid</p>
                                    <p class="text-sm font-semibold text-emerald-600">{{ \App\Support\Money::format($paidAmount) }}</p>
                                </div>
                                @if($closedAmount > 0)
                                    <div>
                                        <p class="text-[11px] uppercase tracking-wide text-gray-400">Closed</p>
                                        <p class="text-sm font-semibold text-gray-500">{{ \App\Support\Money::format($closedAmount) }}</p>
                                    </div>
                                @endif
                                <div>
                                    <p class="text-[11px] uppercase tracking-wide text-gray-400">Due</p>
                                    <p class="text-sm font-semibold {{ $dueAmount > 0 ? 'text-red-600' : 'text-gray-400' }}">{{ \App\Support\Money::format($dueAmount) }}</p>
                                </div>
                                @if($refundRequested > 0)
                                    <div>
                                        <p class="text-[11px] uppercase tracking-wide text-gray-400">Refund payable</p>
                                        <p class="text-sm font-semibold {{ $refundPayable > 0 ? 'text-amber-600' : 'text-gray-400' }}">{{ \App\Support\Money::format($refundPayable) }}</p>
                                        <p class="text-[11px] text-gray-400">{{ \App\Support\Money::format($enrollment->refunded()) }} of {{ \App\Support\Money::format($refundRequested) }} refunded</p>
                                    </div>
                                @endif
                                @isset($paymentBadges[$paymentStatus])
                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $paymentBadges[$paymentStatus][1] }}">
                                        {{ $paymentBadges[$paymentStatus][0] }}
                                    </span>
                                @endisset
                                <div class="ml-auto flex flex-wrap items-center justify-end gap-2">
                                    @if($transactions->isNotEmpty())
                                        <button type="button" @click="showPayments = !showPayments"
                                            class="{{ $txButton }} text-gray-600 bg-gray-100 hover:bg-gray-200">
                                            <i class="bx bx-receipt text-base"></i>
                                            {{ $transactions->count() }} {{ Str::plural('transaction', $transactions->count()) }}
                                            <i class="bx bx-chevron-down transition" :class="showPayments && 'rotate-180'"></i>
                                        </button>
                                    @endif
                                    @if($canCollect && $dueAmount > 0)
                                        <button type="button" wire:click="openTransaction({{ $enrollment->id }}, 'receipt')"
                                            class="{{ $txButton }} text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm">
                                            <i class="bx bx-plus text-base"></i> Collect payment
                                        </button>
                                    @endif
                                    @if($canCollect && ! $cancelled)
                                        <button type="button" wire:click="openTransaction({{ $enrollment->id }}, 'course_fee')"
                                            class="{{ $txButton }} text-indigo-700 bg-indigo-50 hover:bg-indigo-100">
                                            <i class="bx bx-file text-base"></i> Add fee
                                        </button>
                                        @if($dueAmount > 0)
                                            <button type="button" wire:click="openTransaction({{ $enrollment->id }}, 'discount')"
                                                class="{{ $txButton }} text-violet-700 bg-violet-50 hover:bg-violet-100">
                                                <i class="bx bx-purchase-tag text-base"></i> Give discount
                                            </button>
                                        @endif
                                    @endif
                                    @if($cancelled && $canCloseDue && $dueAmount > 0)
                                        <button type="button" wire:click="openTransaction({{ $enrollment->id }}, 'enrollment_cancelled')"
                                            class="{{ $txButton }} text-gray-700 bg-gray-100 hover:bg-gray-200">
                                            <i class="bx bx-block text-base"></i> Close due
                                        </button>
                                    @endif
                                    @if($cancelled && $canRefund && $dueAmount <= 0 && $enrollment->refundable() > 0)
                                        <button type="button" wire:click="openTransaction({{ $enrollment->id }}, 'refund_request')"
                                            class="{{ $txButton }} text-amber-700 bg-amber-50 hover:bg-amber-100">
                                            <i class="bx bx-revision text-base"></i> Request refund
                                        </button>
                                    @endif
                                    @if($canRefund && $refundPayable > 0)
                                        <button type="button" wire:click="openTransaction({{ $enrollment->id }}, 'refund')"
                                            class="{{ $txButton }} text-white bg-red-600 hover:bg-red-700 shadow-sm">
                                            <i class="bx bx-undo text-base"></i> Pay refund
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if($payable > 0)
                                <div class="mt-3 h-1.5 rounded-full bg-gray-100 overflow-hidden flex">
                                    <div class="h-full bg-emerald-500" style="width: {{ min(100, round($paidAmount / $payable * 100)) }}%"></div>
                                    @if($closedAmount > 0)
                                        <div class="h-full bg-gray-300" style="width: {{ min(100, round($closedAmount / $payable * 100)) }}%"></div>
                                    @endif
                                </div>
                            @endif

                            @if($transactions->isNotEmpty())
                                <div x-show="showPayments" x-transition x-cloak class="mt-3 rounded-xl border border-gray-100 overflow-x-auto">
                                    <table class="w-full text-sm">
                                        <thead class="bg-gray-50 text-[11px] uppercase tracking-wide text-gray-400">
                                            <tr>
                                                <th class="px-3 py-2 text-left font-medium">Trx no.</th>
                                                <th class="px-3 py-2 text-left font-medium">Type</th>
                                                <th class="px-3 py-2 text-left font-medium">Date</th>
                                                <th class="px-3 py-2 text-left font-medium">Method</th>
                                                <th class="px-3 py-2 text-right font-medium">Amount</th>
                                                <th class="px-3 py-2"></th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100">
                                            @foreach($transactions as $payment)
                                                <tr wire:key="pay-{{ $payment->id }}">
                                                    <td class="px-3 py-2">
                                                        <p class="font-mono text-xs text-gray-900">{{ $payment->trx_no }}</p>
                                                        @if($payment->receiver)<p class="text-[11px] text-gray-400">by {{ $payment->receiver->name }}</p>@endif
                                                    </td>
                                                    <td class="px-3 py-2">
                                                        <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[11px] font-medium ring-1 ring-inset whitespace-nowrap {{ $payment->type->badgeClasses() }}">
                                                            <i class="bx {{ $payment->type->icon() }}"></i>{{ $payment->type->label() }}
                                                        </span>
                                                        <span class="ml-1 rounded px-1 py-0.5 text-[10px] font-semibold uppercase {{ $T::flowClasses($payment->flow) }}">{{ $payment->flow }}</span>
                                                    </td>
                                                    <td class="px-3 py-2 text-gray-600 whitespace-nowrap">{{ $payment->paid_on?->format('d M Y') }}</td>
                                                    <td class="px-3 py-2 text-gray-600">
                                                        @if($payment->method)
                                                            <span class="inline-flex items-center gap-1"><i class="bx {{ $payment->method->icon() }} text-gray-400"></i>{{ $payment->method->label() }}</span>
                                                        @else
                                                            <span class="text-gray-300">—</span>
                                                        @endif
                                                        @if($payment->reference)<p class="text-[11px] text-gray-400 font-mono">{{ $payment->reference }}</p>@endif
                                                        @if($payment->note)<p class="text-[11px] text-gray-400">{{ $payment->note }}</p>@endif
                                                    </td>
                                                    <td class="px-3 py-2 text-right font-medium whitespace-nowrap {{ $payment->flow === 'in' ? 'text-emerald-600' : ($payment->flow === 'out' ? 'text-red-600' : 'text-gray-900') }}">
                                                        {{ $payment->flow === 'out' ? '−' : '' }}{{ \App\Support\Money::format($payment->amount) }}
                                                    </td>
                                                    <td class="px-3 py-2">
                                                        <div class="flex items-center justify-end gap-0.5">
                                                            <a href="{{ route('admin.payments.receipt', [$payment, 'preview' => 1]) }}" target="_blank" title="Print voucher"
                                                                class="w-7 h-7 inline-flex items-center justify-center rounded-md text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition">
                                                                <i class="bx bx-printer text-base"></i>
                                                            </a>
                                                            <a href="{{ route('admin.payments.receipt', $payment) }}" title="Download voucher"
                                                                class="w-7 h-7 inline-flex items-center justify-center rounded-md text-emerald-600 hover:bg-emerald-50 transition">
                                                                <i class="bx bx-download text-base"></i>
                                                            </a>
                                                            @if($canVoidPayment)
                                                                <button type="button" title="Void"
                                                                    @click="Swal.fire({
                                                                        title: @js('Void ' . $payment->trx_no . '?'),
                                                                        text: @js($payment->type->label() . ' ' . \App\Support\Money::format($payment->amount) . '. ' . $payment->type->voidEffect()),
                                                                        icon: 'warning', showCancelButton: true,
                                                                        confirmButtonColor: '#ef4444', confirmButtonText: 'Void'
                                                                    }).then(r => { if (r.isConfirmed) $wire.voidPayment({{ $payment->id }}) })"
                                                                    class="w-7 h-7 inline-flex items-center justify-center rounded-md text-gray-400 hover:bg-red-50 hover:text-red-500 transition">
                                                                    <i class="bx bx-x-circle text-base"></i>
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        @endif
                    </div>
                    @endif

                    {{-- Certificates --}}
                    <div class="p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @foreach($certificateTypes as $certType)
                            @php $cert = $enrollment->currentCertificates->first(fn ($c) => $c->type === $certType); @endphp
                            @if($cert)
                                <div class="relative group rounded-xl border border-gray-200 p-3 hover:border-indigo-300 hover:bg-indigo-50/30 transition">
                                    <div class="flex items-center justify-between gap-2">
                                        {{-- Stretched link: the whole card opens the certificate --}}
                                        <a href="{{ $canCertificate ? route('admin.certificates.edit', $cert) : '#' }}"
                                            class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-900 after:absolute after:inset-0 after:rounded-xl">
                                            <i class="bx {{ $typeIcons[$certType->value] }} text-gray-400 group-hover:text-indigo-500"></i>
                                            {{ Str::before($certType->label(), ' Certificate') }}
                                        </a>
                                        <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $cert->status->badgeClasses() }}">
                                            {{ $cert->status->label() }}
                                        </span>
                                    </div>
                                    <div class="mt-1 flex items-center justify-between gap-2">
                                        <p class="text-xs text-gray-400">
                                            <span class="font-mono" title="Template version">{{ $cert->template_version }}</span> · {{ $cert->updated_at?->diffForHumans() }}
                                        </p>
                                        @if($canPdf && $pdf->canRender($cert))
                                            <a href="{{ route('admin.certificates.pdf', $cert) }}"
                                                title="{{ $cert->status === \App\Enums\Certificate\Status::ISSUED ? 'Download PDF' : 'Download PDF (watermarked ' . Str::lower($cert->status->label()) . ')' }}"
                                                class="relative z-10 -my-1 w-7 h-7 inline-flex items-center justify-center rounded-md transition {{ $cert->status === \App\Enums\Certificate\Status::ISSUED ? 'text-emerald-600 hover:bg-emerald-100' : 'text-gray-400 hover:bg-gray-100 hover:text-gray-700' }}">
                                                <i class="bx bx-download text-base"></i>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @elseif($canCertificate)
                                <a href="{{ route('admin.certificates.create', ['enrollment' => $enrollment->id, 'type' => $certType->value]) }}"
                                    class="rounded-xl border-2 border-dashed border-gray-200 p-3 text-gray-400 hover:border-indigo-300 hover:text-indigo-600 hover:bg-indigo-50/30 transition flex items-center gap-2">
                                    <i class="bx bx-plus-circle text-lg"></i>
                                    <span class="text-sm">{{ Str::before($certType->label(), ' Certificate') }} certificate</span>
                                </a>
                            @else
                                <div class="rounded-xl border border-dashed border-gray-200 p-3 text-xs text-gray-300 flex items-center">
                                    No {{ Str::lower(Str::before($certType->label(), ' Certificate')) }} certificate
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="{{ $card }} px-5 py-14 text-center">
                    <div class="w-14 h-14 mx-auto rounded-full bg-gray-100 flex items-center justify-center">
                        <i class="bx bx-book-bookmark text-2xl text-gray-400"></i>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-gray-700">No enrollments yet</p>
                    <p class="text-xs text-gray-400 mt-0.5">Add an enrollment with the roll and registration numbers, then create certificates for it.</p>
                    @if($canEdit)
                        <button type="button" wire:click="addEnrollment"
                            class="mt-4 inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition">
                            Add enrollment
                        </button>
                    @endif
                </div>
            @endforelse
        </div>
    </div>

    {{-- Enrollment modal --}}
    <div x-cloak x-data="{ open: @entangle('enrollmentModal') }" x-show="open" x-transition.opacity
        @keydown.escape.window="open = false"
        class="fixed inset-0 z-40 flex items-center justify-center bg-black/60 p-4" role="dialog">
        <div class="w-full max-w-xl max-h-[90vh] bg-white rounded-2xl shadow-2xl overflow-y-auto" @click.outside="open = false">
            <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100">
                <div class="w-9 h-9 rounded-lg bg-sky-100 flex items-center justify-center shrink-0">
                    <i class="bx bx-book-bookmark text-lg text-sky-600"></i>
                </div>
                <div class="flex-1">
                    <h2 class="text-base font-semibold text-gray-900">{{ $enrollmentId ? 'Edit enrollment' : 'Add enrollment' }}</h2>
                    <p class="text-xs text-gray-400">{{ $profile->display_name }}</p>
                </div>
                <button @click="open = false" type="button" class="w-8 h-8 flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 transition">
                    <i class="bx bx-x text-xl"></i>
                </button>
            </div>

            <form wire:submit.prevent="saveEnrollment" class="px-6 py-5 space-y-4">
                <div>
                    <label class="{{ $label }}">Course</label>
                    <x-searchable-select
                        wire:key="enrollment-course-{{ $enrollmentId ?? 'new' }}-{{ $courses->count() }}"
                        field="course_id"
                        :options="$courses->pluck('name', 'id')"
                        placeholder="— Select course —"
                        searchPlaceholder="Search courses…"
                    />
                    @error('course_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    @if($courses->isEmpty())
                        <p class="text-xs text-gray-400 mt-1">
                            No courses yet.
                            @can('course.manage') <a href="{{ route('admin.courses') }}" class="text-indigo-600 hover:underline">Add one</a>. @endcan
                        </p>
                    @endif
                </div>
                <div>
                    <label class="{{ $label }}">Institute</label>
                    <select wire:model="institute_id" class="{{ $input }}">
                        <option value="">— No institute —</option>
                        @foreach($institutes as $inst)
                            <option value="{{ $inst->id }}">{{ $inst->name }}{{ $inst->code ? " ({$inst->code})" : '' }}</option>
                        @endforeach
                    </select>
                    @error('institute_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    @if($institutes->isEmpty())
                        <p class="text-xs text-gray-400 mt-1">
                            No institutes yet.
                            @can('institute.manage') <a href="{{ route('admin.institutes') }}" class="text-indigo-600 hover:underline">Add one</a>. @endcan
                        </p>
                    @endif
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="{{ $label }}">Serial no.</label>
                        <input wire:model="serial_no" type="text" class="{{ $input }} font-mono" autocomplete="off">
                        @error('serial_no') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Roll no.</label>
                        <input wire:model="roll_no" type="text" class="{{ $input }} font-mono" autocomplete="off">
                        @error('roll_no') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Registration no.</label>
                        <input wire:model="reg_no" type="text" class="{{ $input }} font-mono" autocomplete="off">
                        @error('reg_no') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $label }}">Start date</label>
                        <x-date-input wire:model="start_date" placeholder="Start date" />
                        @error('start_date') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">End date</label>
                        <x-date-input wire:model="end_date" placeholder="End date" />
                        @error('end_date') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                @if($canEditFee && ! $enrollmentId)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $label }}">Course fee</label>
                        <input wire:model="fee" type="number" step="0.01" min="0" inputmode="decimal" placeholder="0.00" class="{{ $input }}">
                        @error('fee') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Discount</label>
                        <input wire:model="discount" type="number" step="0.01" min="0" inputmode="decimal" placeholder="0.00" class="{{ $input }}">
                        @error('discount') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                @endif
                <div>
                    <label class="{{ $label }}">Status</label>
                    <div class="grid grid-cols-3 gap-1 rounded-lg bg-gray-100 p-0.5">
                        @foreach($enrollmentStatuses as $s)
                            <button type="button" wire:click="$set('enrollment_status', '{{ $s->value }}')"
                                class="px-2 py-1.5 text-xs font-medium rounded-md transition {{ $enrollment_status === $s->value ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
                                {{ $s->label() }}
                            </button>
                        @endforeach
                    </div>
                    @error('enrollment_status') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Cancelling: keep or close the due, and an optional refund request --}}
                @php
                    $cancellingNow = $enrollment_status === 'cancelled' && ! $editingEnrollment?->isCancelled();
                    $modalDue = $editingEnrollment ? $editingEnrollment->due() : max(0, (float) $fee - (float) $discount);
                    $modalPaid = $editingEnrollment?->paid() ?? 0;
                @endphp
                @if($cancellingNow && $paymentsEnabled)
                    <div class="rounded-xl border border-red-100 bg-red-50/40 p-4 space-y-3">
                        <p class="text-sm font-medium text-gray-900 flex items-center gap-1.5"><i class="bx bx-error-circle text-red-500"></i> Cancelling this enrollment</p>
                        @if($modalDue > 0)
                            <div>
                                <p class="text-xs text-gray-600 mb-2">{{ \App\Support\Money::format($modalDue) }} is still due. What happens to it?</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <label class="flex items-start gap-2 rounded-lg border bg-white p-3 cursor-pointer {{ $cancel_due === 'keep' ? 'border-indigo-400 ring-1 ring-indigo-400' : 'border-gray-200' }}">
                                        <input type="radio" wire:model.live="cancel_due" value="keep" class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                                        <span><span class="block text-sm font-medium text-gray-900">Keep due</span><span class="block text-xs text-gray-500">Collect it later, or close it then.</span></span>
                                    </label>
                                    @if($canCloseDue)
                                        <label class="flex items-start gap-2 rounded-lg border bg-white p-3 cursor-pointer {{ $cancel_due === 'close' ? 'border-indigo-400 ring-1 ring-indigo-400' : 'border-gray-200' }}">
                                            <input type="radio" wire:model.live="cancel_due" value="close" class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                                            <span><span class="block text-sm font-medium text-gray-900">Close (due 0)</span><span class="block text-xs text-gray-500">Records an Enrollment Cancelled entry for the whole due.</span></span>
                                        </label>
                                    @endif
                                </div>
                                @error('cancel_due') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                        @else
                            <p class="text-xs text-gray-600">Nothing is due on this enrollment.</p>
                        @endif
                        @if($canRefund && $modalPaid > 0 && ($modalDue <= 0 || $cancel_due === 'close'))
                            <div>
                                <label class="{{ $label }}">Refund requested amount <span class="text-gray-400 font-normal">(optional, up to {{ \App\Support\Money::format($editingEnrollment->refundable()) }})</span></label>
                                <input wire:model="refund_amount" type="number" step="0.01" min="0" inputmode="decimal" placeholder="0.00" class="{{ $input }}">
                                @error('refund_amount') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                    <button @click="open = false" type="button"
                        class="px-4 py-2 text-sm font-medium text-gray-600 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="saveEnrollment"
                        class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition inline-flex items-center gap-2 disabled:opacity-60">
                        <i class="bx bx-loader-alt animate-spin" wire:loading wire:target="saveEnrollment"></i>
                        {{ $enrollmentId ? 'Save changes' : 'Add enrollment' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
    {{-- Transaction modal: receipt, fee, discount, close due, refund request, refund --}}
    @if($canCollect || $canRefund)
    @php
        $tx = $txTypeEnum;
        $txColor = match (true) {
            $tx->isFee() => ['bg-indigo-100 text-indigo-600', 'bg-indigo-600 hover:bg-indigo-700'],
            $tx === $T::DISCOUNT => ['bg-violet-100 text-violet-600', 'bg-violet-600 hover:bg-violet-700'],
            $tx === $T::ENROLLMENT_CANCELLED => ['bg-gray-100 text-gray-600', 'bg-gray-700 hover:bg-gray-800'],
            $tx === $T::REFUND_REQUEST => ['bg-amber-100 text-amber-600', 'bg-amber-600 hover:bg-amber-700'],
            $tx === $T::REFUND => ['bg-red-100 text-red-600', 'bg-red-600 hover:bg-red-700'],
            default => ['bg-emerald-100 text-emerald-600', 'bg-emerald-600 hover:bg-emerald-700'],
        };
        $refundSide = in_array($tx, [$T::REFUND_REQUEST, $T::REFUND], true);
    @endphp
    <div x-cloak x-data="{ open: @entangle('paymentModal') }" x-show="open" x-transition.opacity
        @keydown.escape.window="open = false"
        class="fixed inset-0 z-40 flex items-center justify-center bg-black/60 p-4" role="dialog">
        <div class="w-full max-w-lg max-h-[90vh] bg-white rounded-2xl shadow-2xl overflow-y-auto" @click.outside="open = false">
            <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 {{ $txColor[0] }}">
                    <i class="bx {{ $tx->icon() }} text-lg"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="text-base font-semibold text-gray-900">{{ $tx->actionLabel() }}</h2>
                    <p class="text-xs text-gray-400 truncate">
                        {{ $profile->display_name }}
                        @if($paymentEnrollment) · {{ $paymentEnrollment->course?->name ?? $paymentEnrollment->currentCertificates->first()?->course?->name ?? 'Enrollment #' . $paymentEnrollment->id }} @endif
                    </p>
                </div>
                <button @click="open = false" type="button" class="w-8 h-8 flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 transition">
                    <i class="bx bx-x text-xl"></i>
                </button>
            </div>

            <form wire:submit.prevent="savePayment" class="px-6 py-5 space-y-4">
                @if($paymentEnrollment)
                    <div class="grid grid-cols-3 gap-2 rounded-xl bg-gray-50 p-3 text-center">
                        @foreach($refundSide
                            ? [['Paid', $paymentEnrollment->paid(), 'text-emerald-600'], ['Refund requested', $paymentEnrollment->refundRequested(), 'text-gray-900'], ['Refund payable', $paymentEnrollment->refundPayable(), 'text-amber-600']]
                            : [['Fees', $paymentEnrollment->payable(), 'text-gray-900'], ['Paid', $paymentEnrollment->paid(), 'text-emerald-600'], ['Due', $paymentEnrollment->due(), 'text-red-600']]
                            as [$sumLabel, $sumValue, $sumColor])
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-gray-400">{{ $sumLabel }}</p>
                                <p class="text-sm font-semibold {{ $sumColor }}">{{ \App\Support\Money::format($sumValue) }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($tx->isFee())
                    <div>
                        <label class="{{ $label }}">Fee type <span class="text-red-500">*</span></label>
                        <select wire:model.live="txType" class="{{ $input }}">
                            @foreach($feeTypes as $feeType)
                                <option value="{{ $feeType->value }}">{{ $feeType->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if($tx === $T::ENROLLMENT_CANCELLED)
                    <p class="rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 text-xs text-gray-600">
                        The whole due of <strong>{{ \App\Support\Money::format($paymentEnrollment?->due()) }}</strong> will be closed. It will no longer show as due.
                    </p>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @if($tx !== $T::ENROLLMENT_CANCELLED)
                        <div>
                            <label class="{{ $label }}">Amount <span class="text-red-500">*</span></label>
                            <input wire:model="amount" type="number" step="0.01" min="0.01" inputmode="decimal" class="{{ $input }} text-base font-semibold" autofocus>
                            @error('amount') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div>
                        <label class="{{ $label }}">Date <span class="text-red-500">*</span></label>
                        <x-date-input wire:model="paid_on" placeholder="Date" />
                        @error('paid_on') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                @if($tx === $T::ENROLLMENT_CANCELLED)
                    @error('amount') <p class="text-xs text-red-500 -mt-2">{{ $message }}</p> @enderror
                @endif

                @if($tx->movesMoney())
                    <div>
                        <label class="{{ $label }}">Method</label>
                        <div class="grid grid-cols-4 sm:grid-cols-7 gap-1 rounded-lg bg-gray-100 p-0.5">
                            @foreach($paymentMethods as $m)
                                <button type="button" wire:click="$set('method', '{{ $m->value }}')"
                                    class="px-1 py-1.5 text-xs font-medium rounded-md transition {{ $method === $m->value ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
                                    {{ $m->label() }}
                                </button>
                            @endforeach
                        </div>
                        @error('method') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    @if(\App\Enums\Payment\Method::tryFrom($method)?->needsReference())
                        <div>
                            <label class="{{ $label }}">Transaction / reference no.</label>
                            <input wire:model="reference" type="text" class="{{ $input }} font-mono" autocomplete="off" placeholder="e.g. TrxID or cheque number">
                            @error('reference') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif
                @endif

                <div>
                    <label class="{{ $label }}">Note</label>
                    <input wire:model="note" type="text" class="{{ $input }}" autocomplete="off"
                        placeholder="{{ $tx->isFee() ? 'Optional, e.g. certificate re-issue' : ($tx === $T::RECEIPT ? 'Optional, e.g. 2nd instalment' : 'Optional, e.g. the reason') }}">
                    @error('note') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                    <button @click="open = false" type="button"
                        class="px-4 py-2 text-sm font-medium text-gray-600 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="savePayment"
                        class="px-5 py-2 text-sm font-medium text-white rounded-lg transition inline-flex items-center gap-2 disabled:opacity-60 {{ $txColor[1] }}">
                        <i class="bx bx-loader-alt animate-spin" wire:loading wire:target="savePayment"></i>
                        {{ $tx->isFee() ? 'Add ' . Str::lower($tx->label()) : $tx->actionLabel() }}
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
