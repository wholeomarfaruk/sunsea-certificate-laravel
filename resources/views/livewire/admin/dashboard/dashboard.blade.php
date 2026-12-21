<div x-data x-init="$store.pageName = { name: 'Dashboard', slug: 'dashboard' }" class="space-y-6">
    @php
        $user = auth()->user();
        $card = 'bg-white rounded-2xl shadow-sm border border-gray-200';
        $money = fn ($v) => \App\Support\Money::format($v);
        $nothing = ! $students && ! $certificates && ! $payments;
    @endphp

    {{-- ── Welcome + quick actions ── --}}
    <div class="{{ $card }} p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5 overflow-hidden relative">
        <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full bg-indigo-50"></div>
        <div class="relative">
            <p class="text-xs font-medium uppercase tracking-wider text-indigo-600">{{ now(site_timezone())->format('l, d F Y') }}</p>
            <h1 class="mt-1 text-2xl font-semibold text-gray-900">{{ $greeting }}, {{ $user->name }}</h1>
            <p class="mt-1 text-sm text-gray-500">Here's what is happening at the training centre.</p>
        </div>
        <div class="relative flex flex-wrap gap-2">
            @can('student.create')
                <a href="{{ route('admin.students.create') }}" wire:navigate
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                    Add student
                </a>
            @endcan
            @can('certificate.edit')
                <a href="{{ route('admin.certificates.create') }}" wire:navigate
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M7 3h7l5 5v11a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg>
                    New certificate
                </a>
            @endcan
            @if ($payments)
                <a href="{{ route('admin.payments.index') }}" wire:navigate
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18v10H3zM7 12h.01M17 12h.01M12 14a2 2 0 100-4 2 2 0 000 4z"/></svg>
                    Payments
                </a>
            @endif
            <a href="{{ route('home') }}" target="_blank"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.6-4.4A12 12 0 0112 3a12 12 0 01-8.6 2.6A12 12 0 003 9c0 5.6 3.8 10.3 9 11.6 5.2-1.3 9-6 9-11.6 0-1.2-.2-2.4-.4-3.4z"/></svg>
                Verify page
            </a>
        </div>
    </div>

    @if ($nothing)
        <div class="{{ $card }} p-10 text-center">
            <p class="text-sm font-medium text-gray-700">Welcome!</p>
            <p class="mt-1 text-sm text-gray-500">Your account has no access to students, certificates or payments yet. Ask an administrator for access.</p>
        </div>
    @endif

    {{-- ── Key numbers ── --}}
    @unless ($nothing)
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            @if ($students)
                <a href="{{ route('admin.students.index') }}" wire:navigate class="{{ $card }} p-5 hover:border-indigo-300 transition">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-500">Students</p>
                        <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-5-3.9M9 20H2v-2a4 4 0 015-3.9m10-4.1a3 3 0 11-6 0 3 3 0 016 0zM10 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold text-gray-900">{{ number_format($students['total']) }}</p>
                    <p class="mt-1 text-xs text-gray-500"><span class="font-medium text-gray-700">+{{ number_format($students['new_this_month']) }}</span> this month</p>
                </a>
                <div class="{{ $card }} p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-500">Enrollments</p>
                        <span class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.25v13m0-13C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25m0-13C13.2 5.5 14.8 5 16.5 5s3.3.5 4.5 1.25v13C19.8 18.5 18.2 18 16.5 18s-3.3.5-4.5 1.25"/></svg>
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold text-gray-900">{{ number_format($students['enrollments']) }}</p>
                    <p class="mt-1 text-xs text-gray-500"><span class="font-medium text-gray-700">{{ number_format($students['active_enrollments']) }}</span> active now</p>
                </div>
            @endif

            @if ($certificates)
                <a href="{{ route('admin.certificates.index') }}" wire:navigate class="{{ $card }} p-5 hover:border-indigo-300 transition">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-500">Certificates issued</p>
                        <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.8 4.7a3.4 3.4 0 001.9-.8 3.4 3.4 0 014.6 0c.5.5 1.2.7 1.9.8a3.4 3.4 0 013.1 3.1c.1.7.3 1.4.8 1.9a3.4 3.4 0 010 4.6c-.5.5-.7 1.2-.8 1.9a3.4 3.4 0 01-3.1 3.1c-.7.1-1.4.3-1.9.8a3.4 3.4 0 01-4.6 0 3.4 3.4 0 00-1.9-.8 3.4 3.4 0 01-3.1-3.1c-.1-.7-.3-1.4-.8-1.9a3.4 3.4 0 010-4.6c.5-.5.7-1.2.8-1.9a3.4 3.4 0 013.1-3.1z"/></svg>
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold text-gray-900">{{ number_format($certificates['issued']) }}</p>
                    <p class="mt-1 text-xs text-gray-500">
                        <span class="font-medium text-gray-700">+{{ number_format($certificates['issued_this_month']) }}</span> this month
                        @if ($certificates['drafts'])
                            · <span class="font-medium text-amber-700">{{ number_format($certificates['drafts']) }} draft</span>
                        @endif
                    </p>
                </a>
            @endif

            @if ($payments)
                <a href="{{ route('admin.payments.index') }}" wire:navigate class="{{ $card }} p-5 hover:border-indigo-300 transition">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-500">Collected this month <span class="text-xs text-gray-400">(net)</span></p>
                        <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8c1.1 0 2.1.4 2.6 1M12 8V7m0 1v8m0 0v1m0-1c-1.1 0-2.1-.4-2.6-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold text-gray-900">{{ $money($payments['this_month']) }}</p>
                    <p class="mt-1 text-xs text-gray-500">
                        Last month {{ $money($payments['last_month']) }}
                        @if ($payments['due'] > 0)
                            · <span class="font-medium text-red-700">{{ $money($payments['due']) }} due</span>
                        @endif
                    </p>
                </a>
            @endif
        </div>
    @endunless

    {{-- ── Trends (one measure per chart, each on its own scale) ── --}}
    @if ($students || $payments)
        <div class="grid grid-cols-1 {{ $students && $payments ? 'xl:grid-cols-2' : '' }} gap-6">
            @if ($students)
                @include('livewire.admin.dashboard.partials.trend', [
                    'id' => 'enrollments',
                    'title' => 'New enrollments',
                    'subtitle' => 'Per month, last 12 months',
                    'labels' => $months,
                    'values' => $students['enrollments_per_month'],
                    'money' => false,
                ])
            @endif
            @if ($payments)
                @include('livewire.admin.dashboard.partials.trend', [
                    'id' => 'payments',
                    'title' => 'Payments collected',
                    'subtitle' => 'Net of refunds, per month, last 12 months · ' . \App\Support\Money::code(),
                    'labels' => $months,
                    'values' => $payments['per_month'],
                    'money' => true,
                ])
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        {{-- ── Recent enrollments ── --}}
        @if ($students)
            <div class="{{ $card }} overflow-hidden xl:col-span-2 self-start">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">Recent enrollments</h2>
                        <p class="text-xs text-gray-400">Latest students added to a course</p>
                    </div>
                    <a href="{{ route('admin.students.index') }}" wire:navigate class="text-xs font-medium text-indigo-600 hover:text-indigo-700">View all →</a>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse ($students['recent'] as $enrollment)
                        @php
                            $profile = $enrollment->student?->profile;
                            $course = $enrollment->currentCertificates->first()?->course;
                        @endphp
                        <div class="px-6 py-3 flex items-center gap-3">
                            <img src="{{ $profile?->avatarUrl() }}" alt="" class="w-9 h-9 rounded-full object-cover bg-gray-100 shrink-0">
                            <div class="min-w-0 flex-1">
                                @if ($profile)
                                    <a href="{{ route('admin.students.show', $profile) }}" wire:navigate class="text-sm font-medium text-gray-900 hover:text-indigo-600 truncate block">{{ $profile->display_name }}</a>
                                @else
                                    <span class="text-sm text-gray-400">Removed student</span>
                                @endif
                                <p class="text-xs text-gray-500 truncate">
                                    {{ $course?->name ?? 'No course yet' }}
                                    @if ($enrollment->roll_no) · Roll {{ $enrollment->roll_no }} @endif
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="inline-flex text-xs font-medium px-2 py-0.5 rounded-full ring-1 ring-inset {{ $enrollment->status->badgeClasses() }}">{{ $enrollment->status->label() }}</span>
                                <p class="mt-1 text-xs text-gray-400">{{ $enrollment->created_at?->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="px-6 py-8 text-center text-sm text-gray-400">No enrollments yet.</p>
                    @endforelse
                </div>
            </div>
        @endif

        {{-- ── Certificates ── --}}
        @if ($certificates)
            <div class="space-y-6 {{ $students ? '' : 'xl:col-span-3' }}">
                <div class="{{ $card }} p-6">
                    <h2 class="text-sm font-semibold text-gray-900">Certificates by type</h2>
                    <p class="text-xs text-gray-400">Issued, current versions</p>
                    @php $max = max(1, collect($certificates['by_type'])->max('total')); @endphp
                    <div class="mt-5 space-y-4">
                        @foreach ($certificates['by_type'] as $row)
                            <div>
                                <div class="flex items-center justify-between text-sm">
                                    <span class="text-gray-700">{{ $row['label'] }}</span>
                                    <span class="font-semibold text-gray-900 tabular-nums">{{ number_format($row['total']) }}</span>
                                </div>
                                <div class="mt-1.5 h-2 rounded-full bg-gray-100 overflow-hidden">
                                    <div class="h-full rounded-full" style="width: {{ round($row['total'] / $max * 100, 1) }}%; background: #257de0"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="{{ $card }} overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900">Waiting to be issued</h2>
                            <p class="text-xs text-gray-400">Draft certificates</p>
                        </div>
                        @if ($certificates['drafts'])
                            <span class="inline-flex text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-100 text-amber-700">{{ number_format($certificates['drafts']) }}</span>
                        @endif
                    </div>
                    <div class="divide-y divide-gray-100">
                        @forelse ($certificates['pending'] as $draft)
                            <a href="{{ route('admin.certificates.edit', $draft) }}" wire:navigate class="px-6 py-3 flex items-center justify-between gap-3 hover:bg-gray-50">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate">{{ $draft->field('student_name') ?: $draft->enrollment?->student?->profile?->display_name ?? '—' }}</p>
                                    <p class="text-xs text-gray-500 truncate">{{ $draft->type->label() }} · {{ $draft->course?->name ?? '—' }}</p>
                                </div>
                                <span class="text-xs text-gray-400 shrink-0">{{ $draft->updated_at?->diffForHumans() }}</span>
                            </a>
                        @empty
                            <div class="px-6 py-8 text-center">
                                <p class="text-sm text-gray-500">All caught up</p>
                                <p class="text-xs text-gray-400">No draft certificates.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- ── Recent payments ── --}}
    @if ($payments)
        <div class="{{ $card }} overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">Recent payments</h2>
                    <p class="text-xs text-gray-400">Latest money received and refunded</p>
                </div>
                <a href="{{ route('admin.payments.index') }}" wire:navigate class="text-xs font-medium text-indigo-600 hover:text-indigo-700">View all →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-xs text-gray-500">
                        <tr>
                            <th class="px-6 py-2.5 text-left font-medium">Student</th>
                            <th class="px-6 py-2.5 text-left font-medium">Date</th>
                            <th class="px-6 py-2.5 text-left font-medium">Method</th>
                            <th class="px-6 py-2.5 text-right font-medium">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($payments['recent'] as $payment)
                            <tr>
                                <td class="px-6 py-3 text-gray-900">
                                    {{ $payment->enrollment?->student?->profile?->display_name ?? '—' }}
                                    <p class="text-xs text-gray-400">{{ $payment->type->label() }} · <span class="font-mono">{{ $payment->trx_no }}</span></p>
                                </td>
                                <td class="px-6 py-3 text-gray-500">{{ $payment->paid_on?->format('d M Y') }}</td>
                                <td class="px-6 py-3 text-gray-500">{{ $payment->method?->label() ?? '—' }}</td>
                                <td class="px-6 py-3 text-right font-medium tabular-nums {{ $payment->flow === 'out' ? 'text-red-600' : 'text-gray-900' }}">{{ $payment->flow === 'out' ? '−' : '' }}{{ $money($payment->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-6 py-8 text-center text-gray-400">No payments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
