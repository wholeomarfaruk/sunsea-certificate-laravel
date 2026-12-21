<?php

namespace App\Services;

use App\Enums\Certificate\Status;
use App\Enums\Certificate\Type;
use App\Enums\Payment\Method;
use App\Enums\Payment\TransactionType;
use App\Enums\Student\EnrollmentStatus;
use App\Models\Course;
use App\Models\EnrollmentPayment;
use App\Models\StudentCertificate;
use App\Models\StudentEnrollment;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\Money;
use App\Support\Payments;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Admin → Reports. Each report is built from the same filters and returns
 *
 *   ['tiles'  => [[label, value, icon, color], …],
 *    'tables' => [['title', 'columns' => [key => label], 'numeric' => [keys],
 *                  'rows' => [[key => text], …], 'totals' => ?[key => text],
 *                  'paginate' => bool], …]]
 *
 * Cell values are ready-to-show text, so the page and the CSV export match.
 * Dates are read in the site timezone; amounts are plain numbers (the column
 * label carries the currency code).
 *
 * Filters: from, to (Y-m-d), institute (id), course (id), type (certificate
 * type), status (enrollment status).
 */
class ReportService
{
    /** key => [label, boxicon, description, needs payments] */
    public const REPORTS = [
        'overview' => ['Monthly Summary', 'bx-line-chart', 'Enrollments, certificates issued and fees collected, month by month.', false],
        'enrollments' => ['Enrollment Register', 'bx-list-ul', 'Every enrollment with its student, numbers, course and status.', false],
        'courses' => ['Course-wise Report', 'bx-book-open', 'Students and certificates for each course.', false],
        'certificates' => ['Certificate Issue Register', 'bx-badge-check', 'Certificates issued in a period, by type and course.', false],
        'pending' => ['Pending Certificates', 'bx-time-five', 'Enrollments whose Test or Course certificate is not issued yet.', false],
        'results' => ['Test Results', 'bx-spreadsheet', 'Marks and grades from issued test certificates, with the grade distribution.', false],
        'collections' => ['Fee Collection', 'bx-wallet', 'Money received and refunded (in, out and net), by method, collector and day.', true],
        'dues' => ['Outstanding Dues', 'bx-error-circle', 'Students who still owe fees, and refunds still to pay back.', true],
    ];

    protected array $filters = [];

    /** Reports this user may open. */
    public static function available(?User $user = null): array
    {
        $user ??= auth()->user();
        if (! $user?->can('report.view')) {
            return [];
        }

        $money = Payments::enabled() && $user->can('payment.view');

        return array_filter(self::REPORTS, fn ($r) => ! $r[3] || $money);
    }

    public static function showMoney(?User $user = null): bool
    {
        $user ??= auth()->user();

        return Payments::enabled() && (bool) $user?->can('payment.view');
    }

    public function build(string $report, array $filters): array
    {
        $this->filters = $this->normalize($filters);

        return match ($report) {
            'overview' => $this->overview(),
            'enrollments' => $this->enrollments(),
            'courses' => $this->courses(),
            'certificates' => $this->certificates(),
            'pending' => $this->pending(),
            'results' => $this->results(),
            'collections' => $this->collections(),
            'dues' => $this->dues(),
            default => ['tiles' => [], 'tables' => []],
        };
    }

    /** Human description of the active filters, e.g. for the CSV header. */
    public function describeFilters(array $filters): string
    {
        $f = $this->normalize($filters);
        $parts = [];
        if ($f['from'] || $f['to']) {
            $parts[] = 'Period: '.($f['from']?->format('d M Y') ?? 'start').' – '.($f['to']?->format('d M Y') ?? 'today');
        }
        if ($f['institute']) {
            $parts[] = 'Institute: '.(\App\Models\Institute::find($f['institute'])?->name ?? '#'.$f['institute']);
        }
        if ($f['course']) {
            $parts[] = 'Course: '.(Course::withTrashed()->find($f['course'])?->name ?? '#'.$f['course']);
        }
        if ($f['type']) {
            $parts[] = 'Certificate: '.$f['type']->label();
        }
        if ($f['status']) {
            $parts[] = 'Status: '.$f['status']->label();
        }

        return $parts ? implode(' · ', $parts) : 'All records';
    }

    /* ───────────────────────── Reports ───────────────────────── */

    protected function overview(): array
    {
        $money = self::showMoney();
        $tz = site_timezone();

        // Months shown: the chosen period, else the last 12 months (at most 36).
        $end = ($this->filters['to'] ?? CarbonImmutable::now($tz))->startOfMonth();
        $start = ($this->filters['from'] ?? $end->subMonths(11))->startOfMonth();
        if ($start->diffInMonths($end) > 35) {
            $start = $end->subMonths(35);
        }
        $from = $start;
        $to = $end->endOfMonth();

        $months = [];
        for ($m = $start; $m <= $end; $m = $m->addMonth()) {
            $months[$m->format('Y-m')] = ['month' => $m->format('M Y'), 'enrollments' => 0, 'test' => 0, 'course' => 0, 'welder' => 0, 'collected' => 0.0];
        }

        $enrollments = $this->enrollmentQuery(withDates: false)
            ->whereDate('start_date', '>=', $from->format('Y-m-d'))
            ->whereDate('start_date', '<=', $to->format('Y-m-d'))
            ->pluck('start_date');
        foreach ($enrollments as $date) {
            $key = $date?->format('Y-m');
            if (isset($months[$key])) {
                $months[$key]['enrollments']++;
            }
        }

        $certificates = $this->certificateQuery()
            ->where('status', Status::ISSUED->value)
            ->whereBetween('issued_at', [$from->startOfDay()->utc(), $to->endOfDay()->utc()])
            ->get(['type', 'issued_at']);
        foreach ($certificates as $c) {
            $key = local_time($c->issued_at)?->format('Y-m');
            if (isset($months[$key])) {
                $months[$key][$c->type->value]++;
            }
        }

        if ($money) {
            $payments = $this->paymentQuery(withDates: false)
                ->cash()
                ->whereDate('paid_on', '>=', $from->format('Y-m-d'))
                ->whereDate('paid_on', '<=', $to->format('Y-m-d'))
                ->get(['paid_on', 'amount', 'flow']);
            foreach ($payments as $p) {
                $key = $p->paid_on?->format('Y-m');
                if (isset($months[$key])) {
                    $months[$key]['collected'] += $p->signedAmount(); // refunds count against the month they were paid
                }
            }
        }

        $sum = fn ($k) => array_sum(array_column($months, $k));

        $columns = ['month' => 'Month', 'enrollments' => 'New enrollments', 'test' => 'Test certificates', 'course' => 'Course certificates', 'welder' => 'Welder certificates'];
        if ($money) {
            $columns['collected'] = 'Collected, net ('.Money::code().')';
        }

        $rows = collect(array_reverse($months))->map(fn ($m) => [
            'month' => $m['month'],
            'enrollments' => number_format($m['enrollments']),
            'test' => number_format($m['test']),
            'course' => number_format($m['course']),
            'welder' => number_format($m['welder']),
            'collected' => $this->amount($m['collected']),
        ])->values()->all();

        $tiles = [
            ['Students', number_format(StudentProfile::count()), 'bx-group', 'bg-indigo-50 text-indigo-600'],
            ['New enrollments', number_format($sum('enrollments')), 'bx-user-plus', 'bg-sky-50 text-sky-600'],
            ['Certificates issued', number_format($sum('test') + $sum('course') + $sum('welder')), 'bx-badge-check', 'bg-emerald-50 text-emerald-600'],
        ];
        $tiles[] = $money
            ? ['Collected (net)', Money::format($sum('collected')), 'bx-wallet', 'bg-amber-50 text-amber-600']
            : ['Drafts waiting', number_format(StudentCertificate::current()->where('status', Status::DRAFT->value)->count()), 'bx-edit', 'bg-amber-50 text-amber-600'];

        return [
            'tiles' => $tiles,
            'tables' => [[
                'title' => 'Month by month ('.$start->format('M Y').' – '.$end->format('M Y').')',
                'columns' => $columns,
                'numeric' => ['enrollments', 'test', 'course', 'welder', 'collected'],
                'rows' => $rows,
                'totals' => [
                    'month' => 'Total',
                    'enrollments' => number_format($sum('enrollments')),
                    'test' => number_format($sum('test')),
                    'course' => number_format($sum('course')),
                    'welder' => number_format($sum('welder')),
                    'collected' => $this->amount($sum('collected')),
                ],
                'paginate' => false,
            ]],
        ];
    }

    protected function enrollments(): array
    {
        $money = self::showMoney();

        $enrollments = $this->enrollmentQuery()
            ->with(['student.profile', 'student.assignment', 'institute', 'currentCertificates.course'])
            ->withTotals()
            ->orderByDesc('start_date')->orderByDesc('id')
            ->get();

        $columns = [
            'student_id' => 'Student ID', 'name' => 'Name', 'phone' => 'Phone', 'serial' => 'Serial', 'reg' => 'Reg. No', 'roll' => 'Roll No',
            'course' => 'Course', 'institute' => 'Institute', 'start' => 'Start', 'end' => 'End', 'status' => 'Status',
        ];
        if ($money) {
            $columns += ['payable' => 'Payable ('.Money::code().')', 'paid' => 'Paid', 'due' => 'Due'];
        }

        $rows = $enrollments->map(fn (StudentEnrollment $e) => $this->studentCells($e) + [
            'course' => $this->courseName($e),
            'institute' => $e->institute?->name ?? '',
            'start' => $e->start_date?->format('d M Y') ?? '',
            'end' => $e->end_date?->format('d M Y') ?? '',
            'status' => $e->status?->label() ?? '',
            'payable' => $this->amount($e->payable()),
            'paid' => $this->amount($e->paid()),
            'due' => $this->amount($e->due()),
        ])->all();

        $count = fn (EnrollmentStatus $s) => $enrollments->where('status', $s)->count();

        $totals = null;
        if ($money) {
            $totals = ['student_id' => 'Total', 'payable' => $this->amount($enrollments->sum(fn ($e) => $e->payable())),
                'paid' => $this->amount($enrollments->sum(fn ($e) => $e->paid())), 'due' => $this->amount($enrollments->sum(fn ($e) => $e->due()))];
        }

        return [
            'tiles' => [
                ['Enrollments', number_format($enrollments->count()), 'bx-list-ul', 'bg-indigo-50 text-indigo-600'],
                ['Active', number_format($count(EnrollmentStatus::ACTIVE)), 'bx-run', 'bg-sky-50 text-sky-600'],
                ['Completed', number_format($count(EnrollmentStatus::COMPLETED)), 'bx-check-circle', 'bg-emerald-50 text-emerald-600'],
                ['Cancelled', number_format($count(EnrollmentStatus::CANCELLED)), 'bx-x-circle', 'bg-red-50 text-red-600'],
            ],
            'tables' => [[
                'title' => 'Enrollments',
                'columns' => $columns,
                'numeric' => ['payable', 'paid', 'due'],
                'rows' => $rows,
                'totals' => $totals,
                'paginate' => true,
            ]],
        ];
    }

    protected function courses(): array
    {
        $money = self::showMoney();

        $certificates = $this->certificateQuery()
            ->whereNotNull('course_id')
            ->whereHas('enrollment', fn (Builder $e) => $this->applyEnrollmentFilters($e))
            ->with(['course' => fn ($q) => $q->withTrashed(), 'enrollment' => fn ($q) => $q->withTotals()])
            ->get(['id', 'course_id', 'student_enrollment_id', 'type', 'status']);

        $rows = $certificates->groupBy('course_id')->map(function (Collection $certs) {
            $enrollments = $certs->pluck('enrollment')->filter()->unique('id');
            $issued = fn (Type $t) => $certs->where('type', $t)->where('status', Status::ISSUED)->count();

            return [
                'course' => $certs->first()->course?->name ?? 'Unknown course',
                'students' => $enrollments->count(),
                'completed' => $enrollments->where('status', EnrollmentStatus::COMPLETED)->count(),
                'test' => $issued(Type::TEST),
                'course_cert' => $issued(Type::COURSE),
                'welder' => $issued(Type::WELDER),
                'drafts' => $certs->where('status', Status::DRAFT)->count(),
                'payable' => $enrollments->sum(fn ($e) => $e->payable()),
                'paid' => $enrollments->sum(fn ($e) => $e->paid()),
                'due' => $enrollments->sum(fn ($e) => $e->due()),
            ];
        })->sortByDesc('students')->values();

        $columns = ['course' => 'Course', 'students' => 'Students', 'completed' => 'Completed', 'test' => 'Test issued', 'course_cert' => 'Course issued', 'welder' => 'Welder issued', 'drafts' => 'Drafts'];
        if ($money) {
            $columns += ['payable' => 'Payable ('.Money::code().')', 'paid' => 'Collected', 'due' => 'Due'];
        }

        $format = fn (array $r) => [
            'course' => $r['course'],
            'students' => number_format($r['students']), 'completed' => number_format($r['completed']),
            'test' => number_format($r['test']), 'course_cert' => number_format($r['course_cert']),
            'welder' => number_format($r['welder']), 'drafts' => number_format($r['drafts']),
            'payable' => $this->amount($r['payable']), 'paid' => $this->amount($r['paid']), 'due' => $this->amount($r['due']),
        ];

        $total = ['course' => 'Total'];
        foreach (['students', 'completed', 'test', 'course_cert', 'welder', 'drafts', 'payable', 'paid', 'due'] as $k) {
            $total[$k] = $rows->sum($k);
        }

        return [
            'tiles' => [
                ['Courses', number_format($rows->count()), 'bx-book-open', 'bg-indigo-50 text-indigo-600'],
                ['Students', number_format($total['students']), 'bx-group', 'bg-sky-50 text-sky-600'],
                ['Certificates issued', number_format($total['test'] + $total['course_cert'] + $total['welder']), 'bx-badge-check', 'bg-emerald-50 text-emerald-600'],
                $money
                    ? ['Due', Money::format($total['due']), 'bx-time-five', 'bg-red-50 text-red-600']
                    : ['Drafts', number_format($total['drafts']), 'bx-edit', 'bg-amber-50 text-amber-600'],
            ],
            'tables' => [[
                'title' => 'Courses (students counted by enrollment start date)',
                'columns' => $columns,
                'numeric' => ['students', 'completed', 'test', 'course_cert', 'welder', 'drafts', 'payable', 'paid', 'due'],
                'rows' => $rows->map($format)->all(),
                'totals' => $format($total),
                'paginate' => false,
            ]],
        ];
    }

    protected function certificates(): array
    {
        $certificates = $this->certificateQuery()
            ->where('status', Status::ISSUED->value)
            ->when($this->filters['from'], fn ($q, $d) => $q->where('issued_at', '>=', $d->startOfDay()->utc()))
            ->when($this->filters['to'], fn ($q, $d) => $q->where('issued_at', '<=', $d->endOfDay()->utc()))
            ->whereHas('enrollment', fn (Builder $e) => $this->applyEnrollmentFilters($e, withDates: false))
            ->with(['enrollment.student.profile', 'enrollment.student.assignment', 'course' => fn ($q) => $q->withTrashed(), 'issuer:id,name'])
            ->orderByDesc('issued_at')->orderByDesc('id')
            ->get();

        $rows = $certificates->map(fn (StudentCertificate $c) => [
            'type' => $c->type->label(),
            'number' => (string) ($c->field('certificate_number') ?? ''),
        ] + $this->studentCells($c->enrollment) + [
            'course' => $c->course?->name ?? '',
            'issued' => local_time($c->issued_at)?->format('d M Y') ?? '',
            'by' => $c->issuer?->name ?? '',
        ])->all();

        $count = fn (Type $t) => $certificates->where('type', $t)->count();

        return [
            'tiles' => [
                ['Issued', number_format($certificates->count()), 'bx-badge-check', 'bg-indigo-50 text-indigo-600'],
                ['Test', number_format($count(Type::TEST)), 'bx-spreadsheet', 'bg-sky-50 text-sky-600'],
                ['Course', number_format($count(Type::COURSE)), 'bx-award', 'bg-emerald-50 text-emerald-600'],
                ['Welder', number_format($count(Type::WELDER)), 'bx-wrench', 'bg-amber-50 text-amber-600'],
            ],
            'tables' => [[
                'title' => 'Certificates issued (by issue date)',
                'columns' => ['type' => 'Type', 'number' => 'Certificate No', 'student_id' => 'Student ID', 'name' => 'Name', 'phone' => 'Phone',
                    'serial' => 'Serial', 'reg' => 'Reg. No', 'roll' => 'Roll No', 'course' => 'Course', 'issued' => 'Issued on', 'by' => 'Issued by'],
                'numeric' => [],
                'rows' => $rows,
                'totals' => null,
                'paginate' => true,
            ]],
        ];
    }

    protected function pending(): array
    {
        // Welder certificates are only for some students: checked only when chosen.
        $types = $this->filters['type'] ? [$this->filters['type']] : [Type::TEST, Type::COURSE];

        $enrollments = $this->enrollmentQuery()
            ->where('status', '!=', EnrollmentStatus::CANCELLED->value)
            ->with(['student.profile', 'student.assignment', 'currentCertificates.course'])
            ->orderByDesc('start_date')->orderByDesc('id')
            ->get();

        $missing = array_fill_keys(array_map(fn ($t) => $t->value, $types), 0);
        $drafts = 0;
        $rows = [];

        foreach ($enrollments as $e) {
            $cells = [];
            $pending = false;
            foreach ($types as $type) {
                $cert = $e->currentCertificates->firstWhere('type', $type);
                $state = $cert?->status->label() ?? 'Not created';
                if ($cert?->status !== Status::ISSUED) {
                    $pending = true;
                    $missing[$type->value]++;
                    $drafts += $cert?->status === Status::DRAFT ? 1 : 0;
                }
                $cells[$type->value] = $state;
            }
            if ($pending) {
                $rows[] = $this->studentCells($e) + ['course' => $this->courseName($e), 'status' => $e->status?->label() ?? ''] + $cells;
            }
        }

        $columns = ['student_id' => 'Student ID', 'name' => 'Name', 'phone' => 'Phone', 'serial' => 'Serial', 'reg' => 'Reg. No', 'roll' => 'Roll No', 'course' => 'Course', 'status' => 'Enrollment'];
        foreach ($types as $type) {
            $columns[$type->value] = $type->label();
        }

        $tiles = [['Enrollments waiting', number_format(count($rows)), 'bx-time-five', 'bg-indigo-50 text-indigo-600']];
        foreach ($types as $type) {
            $tiles[] = [$type->label().' not issued', number_format($missing[$type->value]), 'bx-error-circle', 'bg-red-50 text-red-600'];
        }
        $tiles[] = ['Drafts to issue', number_format($drafts), 'bx-edit', 'bg-amber-50 text-amber-600'];

        return [
            'tiles' => array_slice($tiles, 0, 4),
            'tables' => [[
                'title' => 'Enrollments with a certificate not issued (cancelled enrollments left out)',
                'columns' => $columns,
                'numeric' => [],
                'rows' => $rows,
                'totals' => null,
                'paginate' => true,
            ]],
        ];
    }

    protected function results(): array
    {
        $certificates = $this->certificateQuery()
            ->where('type', Type::TEST->value)
            ->where('status', Status::ISSUED->value)
            ->when($this->filters['from'], fn ($q, $d) => $q->where('issued_at', '>=', $d->startOfDay()->utc()))
            ->when($this->filters['to'], fn ($q, $d) => $q->where('issued_at', '<=', $d->endOfDay()->utc()))
            ->whereHas('enrollment', fn (Builder $e) => $this->applyEnrollmentFilters($e, withDates: false))
            ->with(['enrollment.student.profile', 'enrollment.student.assignment', 'course' => fn ($q) => $q->withTrashed()])
            ->orderByDesc('issued_at')->orderByDesc('id')
            ->get();

        // Marks are stored as entered: "60%" in imported data, "90" in new ones.
        // The overall result is the template's total_mark field.
        $number = fn ($v) => preg_match('/-?\d+(?:\.\d+)?/', (string) $v, $m) ? (float) $m[0] : null;
        $show = fn (?float $v) => $v === null ? '' : rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');

        $overall = [];
        $grades = [];
        $rows = $certificates->map(function (StudentCertificate $c) use ($number, &$overall, &$grades) {
            if (($score = $number($c->field('total_mark'))) !== null) {
                $overall[] = $score;
            }
            // "(B+)" in imported data is the same grade as "B+".
            $grade = strtoupper(trim((string) $c->field('grade'), " \t()"));
            $key = $grade !== '' ? $grade : 'No grade';
            $grades[$key] = ($grades[$key] ?? 0) + 1;

            return $this->studentCells($c->enrollment) + [
                'course' => $c->course?->name ?? '',
                'test_date' => ($d = $c->field('test_date')) ? (rescue(fn () => CarbonImmutable::parse($d)->format('d M Y'), (string) $d, false)) : '',
                'written' => (string) ($c->field('written_mark') ?? ''),
                'practical' => (string) ($c->field('practical_mark') ?? ''),
                'viva' => (string) ($c->field('viva_mark') ?? ''),
                'overall' => (string) ($c->field('total_mark') ?? ''),
                'grade' => $grade,
                'recommendation' => (string) ($c->field('recommendation') ?? ''),
            ];
        })->all();

        ksort($grades);
        $graded = array_sum($grades);
        $gradeRows = collect($grades)->map(fn ($n, $g) => [
            'grade' => $g,
            'students' => number_format($n),
            'share' => $graded ? round($n * 100 / $graded, 1).'%' : '',
        ])->values()->all();

        $average = $overall ? array_sum($overall) / count($overall) : null;
        $topGrade = $grades ? array_search(max($grades), $grades, true) : '—';

        return [
            'tiles' => [
                ['Results', number_format(count($rows)), 'bx-spreadsheet', 'bg-indigo-50 text-indigo-600'],
                ['Average result', $average === null ? '—' : $show(round($average, 1)), 'bx-bar-chart-alt-2', 'bg-sky-50 text-sky-600'],
                ['Highest result', $overall ? $show(max($overall)) : '—', 'bx-trophy', 'bg-emerald-50 text-emerald-600'],
                ['Most common grade', (string) $topGrade, 'bx-medal', 'bg-amber-50 text-amber-600'],
            ],
            'tables' => [
                [
                    'title' => 'Grade distribution',
                    'columns' => ['grade' => 'Grade', 'students' => 'Students', 'share' => 'Share'],
                    'numeric' => ['students', 'share'],
                    'rows' => $gradeRows,
                    'totals' => ['grade' => 'Total', 'students' => number_format($graded), 'share' => $graded ? '100%' : ''],
                    'paginate' => false,
                ],
                [
                    'title' => 'Results (issued test certificates, by issue date)',
                    'columns' => ['student_id' => 'Student ID', 'name' => 'Name', 'phone' => 'Phone', 'serial' => 'Serial', 'reg' => 'Reg. No', 'roll' => 'Roll No', 'course' => 'Course',
                        'test_date' => 'Test date', 'written' => 'Written', 'practical' => 'Practical', 'viva' => 'Viva', 'overall' => 'Result', 'grade' => 'Grade', 'recommendation' => 'Recommendation'],
                    'numeric' => ['written', 'practical', 'viva', 'overall'],
                    'rows' => $rows,
                    'totals' => null,
                    'paginate' => true,
                ],
            ],
        ];
    }

    /** Money that changed hands: receipts (in) and refunds (out). */
    protected function collections(): array
    {
        $payments = $this->paymentQuery()->cash()->with('receiver:id,name')->get(['id', 'type', 'flow', 'amount', 'paid_on', 'method', 'received_by']);
        $in = (float) $payments->where('flow', TransactionType::FLOW_IN)->sum('amount');
        $out = (float) $payments->where('flow', TransactionType::FLOW_OUT)->sum('amount');
        $code = Money::code();

        $group = fn (Collection $groups, string $label) => $groups->map(fn (Collection $items, $key) => [
            $label => (string) $key,
            'count' => number_format($items->count()),
            'in' => $this->amount($items->where('flow', TransactionType::FLOW_IN)->sum('amount')),
            'out' => $this->amount($items->where('flow', TransactionType::FLOW_OUT)->sum('amount')),
            'net' => $this->amount($items->sum(fn ($p) => $p->signedAmount())),
        ])->values()->all();

        $byMethod = $payments->groupBy(fn ($p) => $p->method?->label() ?? 'Other')->sortByDesc(fn ($i) => $i->sum('amount'));
        $byCollector = $payments->groupBy(fn ($p) => $p->receiver?->name ?? 'Unknown')->sortByDesc(fn ($i) => $i->sum('amount'));
        $byDay = $payments->sortByDesc('paid_on')->groupBy(fn ($p) => $p->paid_on?->format('d M Y') ?? '');

        $totals = fn (string $label) => [$label => 'Total', 'count' => number_format($payments->count()),
            'in' => $this->amount($in), 'out' => $this->amount($out), 'net' => $this->amount($in - $out)];
        $columns = fn (string $key, string $label) => [$key => $label, 'count' => 'Transactions',
            'in' => "In ({$code})", 'out' => 'Out (refunds)', 'net' => 'Net'];
        $numeric = ['count', 'in', 'out', 'net'];

        $receipts = $payments->where('flow', TransactionType::FLOW_IN)->count();
        $days = max(1, $byDay->count());

        return [
            'tiles' => [
                ['Collected (in)', Money::format($in), 'bx-down-arrow-circle', 'bg-emerald-50 text-emerald-600'],
                ['Refunded (out)', Money::format($out), 'bx-up-arrow-circle', 'bg-red-50 text-red-600'],
                ['Net collection', Money::format($in - $out), 'bx-wallet', 'bg-indigo-50 text-indigo-600'],
                ['Average receipt', Money::format($receipts ? $in / $receipts : 0), 'bx-calculator', 'bg-sky-50 text-sky-600'],
            ],
            'tables' => [
                ['title' => 'By payment method', 'columns' => $columns('method', 'Method'), 'numeric' => $numeric,
                    'rows' => $group($byMethod, 'method'), 'totals' => $totals('method'), 'paginate' => false],
                ['title' => 'By collector', 'columns' => $columns('collector', 'Received / paid by'), 'numeric' => $numeric,
                    'rows' => $group($byCollector, 'collector'), 'totals' => $totals('collector'), 'paginate' => false],
                ['title' => 'By day (average net per day: '.Money::format(($in - $out) / $days).')', 'columns' => $columns('day', 'Date'), 'numeric' => $numeric,
                    'rows' => $group($byDay, 'day'), 'totals' => $totals('day'), 'paginate' => true],
            ],
        ];
    }

    /** Fees still owed (cancelled enrollments too, when their due was kept) and refunds still to pay. */
    protected function dues(): array
    {
        $all = $this->enrollmentQuery()
            ->with(['student.profile', 'student.assignment', 'institute', 'currentCertificates.course'])
            ->withTotals()
            ->get();

        $enrollments = $all->filter(fn (StudentEnrollment $e) => $e->due() > 0)->sortByDesc(fn ($e) => $e->due())->values();
        $refunds = $all->filter(fn (StudentEnrollment $e) => $e->refundPayable() > 0)->sortByDesc(fn ($e) => $e->refundPayable())->values();

        $rows = $enrollments->map(fn (StudentEnrollment $e) => $this->studentCells($e) + [
            'course' => $this->courseName($e),
            'start' => $e->start_date?->format('d M Y') ?? '',
            'status' => $e->status?->label() ?? '',
            'payable' => $this->amount($e->payable()),
            'paid' => $this->amount($e->paid()),
            'due' => $this->amount($e->due()),
        ])->all();

        $refundRows = $refunds->map(fn (StudentEnrollment $e) => $this->studentCells($e) + [
            'course' => $this->courseName($e),
            'paid' => $this->amount($e->paid()),
            'requested' => $this->amount($e->refundRequested()),
            'refunded' => $this->amount($e->refunded()),
            'payable' => $this->amount($e->refundPayable()),
        ])->all();

        $due = $enrollments->sum(fn ($e) => $e->due());
        $paid = $enrollments->sum(fn ($e) => $e->paid());
        $payable = $enrollments->sum(fn ($e) => $e->payable());
        $refundPayable = $refunds->sum(fn ($e) => $e->refundPayable());

        return [
            'tiles' => [
                ['Total due', Money::format($due), 'bx-error-circle', 'bg-red-50 text-red-600'],
                ['Students with dues', number_format($enrollments->count()), 'bx-user-x', 'bg-amber-50 text-amber-600'],
                ['Already paid', Money::format($paid), 'bx-wallet', 'bg-emerald-50 text-emerald-600'],
                ['Refund payable', Money::format($refundPayable), 'bx-revision', 'bg-violet-50 text-violet-600'],
            ],
            'tables' => [
                [
                    'title' => 'Students who owe fees (by enrollment start date; cancelled ones whose due was kept are included)',
                    'columns' => ['student_id' => 'Student ID', 'name' => 'Name', 'phone' => 'Phone', 'serial' => 'Serial', 'reg' => 'Reg. No', 'roll' => 'Roll No',
                        'course' => 'Course', 'start' => 'Start', 'status' => 'Status', 'payable' => 'Fees ('.Money::code().')', 'paid' => 'Paid', 'due' => 'Due'],
                    'numeric' => ['payable', 'paid', 'due'],
                    'rows' => $rows,
                    'totals' => ['student_id' => 'Total', 'payable' => $this->amount($payable), 'paid' => $this->amount($paid), 'due' => $this->amount($due)],
                    'paginate' => true,
                ],
                [
                    'title' => 'Refunds still to pay back',
                    'columns' => ['student_id' => 'Student ID', 'name' => 'Name', 'phone' => 'Phone', 'serial' => 'Serial', 'reg' => 'Reg. No', 'roll' => 'Roll No',
                        'course' => 'Course', 'paid' => 'Paid ('.Money::code().')', 'requested' => 'Refund requested', 'refunded' => 'Refunded', 'payable' => 'Refund payable'],
                    'numeric' => ['paid', 'requested', 'refunded', 'payable'],
                    'rows' => $refundRows,
                    'totals' => ['student_id' => 'Total', 'paid' => $this->amount($refunds->sum(fn ($e) => $e->paid())),
                        'requested' => $this->amount($refunds->sum(fn ($e) => $e->refundRequested())),
                        'refunded' => $this->amount($refunds->sum(fn ($e) => $e->refunded())),
                        'payable' => $this->amount($refundPayable)],
                    'paginate' => false,
                ],
            ],
        ];
    }

    /* ───────────────────────── Queries ───────────────────────── */

    protected function enrollmentQuery(bool $withDates = true): Builder
    {
        return $this->applyEnrollmentFilters(StudentEnrollment::query(), $withDates);
    }

    /** Institute, course, status and (by start date) period filters on an enrollment query. */
    protected function applyEnrollmentFilters(Builder $query, bool $withDates = true): Builder
    {
        $f = $this->filters;

        return $query
            ->when($f['institute'], fn ($q, $id) => $q->where('institute_id', $id))
            ->when($f['course'], fn ($q, $id) => $q->whereHas('currentCertificates', fn ($c) => $c->where('course_id', $id)))
            ->when($f['status'], fn ($q, $s) => $q->where('status', $s->value))
            ->when($withDates && $f['from'], fn ($q) => $q->whereDate('start_date', '>=', $f['from']->format('Y-m-d')))
            ->when($withDates && $f['to'], fn ($q) => $q->whereDate('start_date', '<=', $f['to']->format('Y-m-d')));
    }

    /** Current certificates, by course and type filters. */
    protected function certificateQuery(): Builder
    {
        $f = $this->filters;

        return StudentCertificate::query()
            ->current()
            ->when($f['course'], fn ($q, $id) => $q->where('course_id', $id))
            ->when($f['type'], fn ($q, $t) => $q->where('type', $t->value));
    }

    /** Transactions (voided ones left out) by date, institute and course. */
    protected function paymentQuery(bool $withDates = true): Builder
    {
        $f = $this->filters;

        return EnrollmentPayment::query()
            ->when($withDates && $f['from'], fn ($q) => $q->whereDate('paid_on', '>=', $f['from']->format('Y-m-d')))
            ->when($withDates && $f['to'], fn ($q) => $q->whereDate('paid_on', '<=', $f['to']->format('Y-m-d')))
            ->when($f['institute'] || $f['course'] || $f['status'], fn ($q) => $q->whereHas('enrollment', fn (Builder $e) => $this->applyEnrollmentFilters($e, withDates: false)));
    }

    /* ───────────────────────── Helpers ───────────────────────── */

    protected function normalize(array $filters): array
    {
        $date = function ($v): ?CarbonImmutable {
            if (! is_string($v) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                return null;
            }

            return rescue(fn () => CarbonImmutable::createFromFormat('Y-m-d', $v, site_timezone())->startOfDay(), null, false);
        };

        $from = $date($filters['from'] ?? null);
        $to = $date($filters['to'] ?? null);
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [
            'from' => $from,
            'to' => $to,
            'institute' => (int) ($filters['institute'] ?? 0) ?: null,
            'course' => (int) ($filters['course'] ?? 0) ?: null,
            'type' => Type::tryFrom((string) ($filters['type'] ?? '')),
            'status' => EnrollmentStatus::tryFrom((string) ($filters['status'] ?? '')),
        ];
    }

    /** Student ID, name, phone and enrollment numbers. */
    protected function studentCells(?StudentEnrollment $e): array
    {
        $profile = $e?->student?->profile;

        return [
            'student_id' => (string) ($e?->student?->assignment?->code ?? ''),
            'name' => (string) ($profile?->display_name ?? ''),
            'phone' => (string) ($profile?->fullPhone() ?? ''),
            'serial' => (string) ($e?->serial_no ?? ''),
            'reg' => (string) ($e?->reg_no ?? ''),
            'roll' => (string) ($e?->roll_no ?? ''),
        ];
    }

    /** Course of the enrollment's certificates (they normally share one). */
    protected function courseName(StudentEnrollment $e): string
    {
        return $e->currentCertificates->pluck('course.name')->filter()->unique()->implode(', ');
    }

    protected function amount(float|int|string|null $value): string
    {
        return number_format((float) $value, 2);
    }
}
