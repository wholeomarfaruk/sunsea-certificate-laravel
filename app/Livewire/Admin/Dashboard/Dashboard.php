<?php

namespace App\Livewire\Admin\Dashboard;

use App\Enums\Certificate\Status;
use App\Enums\Certificate\Type;
use App\Enums\Student\EnrollmentStatus;
use App\Models\EnrollmentPayment;
use App\Models\StudentCertificate;
use App\Models\StudentEnrollment;
use App\Models\StudentProfile;
use App\Support\Payments;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Admin / staff home. Every section is shown only to users who may see it
 * (student.view, certificate.view, payment.view), so the same page works for
 * admins and for staff with fewer permissions.
 */
class Dashboard extends Component
{
    /** Months shown in the trend charts, current month included. */
    protected const MONTHS = 12;

    public function render()
    {
        $user = auth()->user();
        $months = $this->months();

        $canStudents = $user->can('student.view');
        $canCertificates = $user->can('certificate.view');
        $canPayments = Payments::enabled() && $user->can('payment.view');

        return view('livewire.admin.dashboard.dashboard', [
            'greeting' => $this->greeting(),
            'months' => $months->map(fn (CarbonInterface $m) => $m->format('M y'))->all(),
            'students' => $canStudents ? $this->studentStats($months) : null,
            'certificates' => $canCertificates ? $this->certificateStats() : null,
            'payments' => $canPayments ? $this->paymentStats($months) : null,
        ])->layout('layouts.admin.admin');
    }

    protected function greeting(): string
    {
        $hour = (int) now(site_timezone())->format('G');

        return match (true) {
            $hour < 12 => 'Good morning',
            $hour < 17 => 'Good afternoon',
            default => 'Good evening',
        };
    }

    /** First day of each of the last MONTHS months, oldest first. */
    protected function months()
    {
        $start = now()->startOfMonth()->subMonths(self::MONTHS - 1);

        return collect(range(0, self::MONTHS - 1))->map(fn ($i) => $start->copy()->addMonths($i));
    }

    /** Counts per month (Y-m => n) for a date column, zero-filled. */
    protected function perMonth($dates, $months): array
    {
        $counts = collect($dates)->countBy(fn ($d) => Carbon::parse($d)->format('Y-m'));

        return $months->map(fn (CarbonInterface $m) => (int) ($counts[$m->format('Y-m')] ?? 0))->all();
    }

    protected function studentStats($months): array
    {
        $since = $months->first();
        $monthStart = now()->startOfMonth();

        return [
            'total' => StudentProfile::count(),
            'new_this_month' => StudentProfile::where('created_at', '>=', $monthStart)->count(),
            'enrollments' => StudentEnrollment::count(),
            'active_enrollments' => StudentEnrollment::where('status', EnrollmentStatus::ACTIVE->value)->count(),
            'enrollments_per_month' => $this->perMonth(
                StudentEnrollment::where('created_at', '>=', $since)->pluck('created_at'),
                $months
            ),
            'recent' => StudentEnrollment::query()
                ->with(['student.profile', 'currentCertificates.course'])
                ->latest('id')
                ->limit(6)
                ->get(),
        ];
    }

    protected function certificateStats(): array
    {
        $current = StudentCertificate::query()->where('is_current', true);

        $byType = (clone $current)->verifiable()
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return [
            'issued' => (int) $byType->sum(),
            'issued_this_month' => (clone $current)->where('status', Status::ISSUED->value)
                ->where('issued_at', '>=', now()->startOfMonth())->count(),
            'drafts' => (clone $current)->where('status', Status::DRAFT->value)->count(),
            'by_type' => collect(Type::cases())->map(fn (Type $t) => [
                'label' => $t->label(),
                'total' => (int) ($byType[$t->value] ?? 0),
            ])->all(),
            'pending' => (clone $current)->where('status', Status::DRAFT->value)
                ->with(['enrollment.student.profile', 'course'])
                ->latest('updated_at')
                ->limit(5)
                ->get(),
        ];
    }

    /** Collected = net cash (receipts − refunds); due includes cancelled enrollments whose due was kept. */
    protected function paymentStats($months): array
    {
        $since = $months->first();
        $monthStart = now()->startOfMonth();
        $net = fn ($query) => (float) $query->selectRaw(EnrollmentPayment::NET_SQL.' as net')->value('net');

        $collected = EnrollmentPayment::cash()
            ->where('paid_on', '>=', $since)
            ->get(['paid_on', 'amount', 'flow'])
            ->groupBy(fn ($p) => $p->paid_on->format('Y-m'))
            ->map(fn ($g) => round((float) $g->sum(fn (EnrollmentPayment $p) => $p->signedAmount()), 2));

        $due = DB::query()
            ->fromSub(StudentEnrollment::query()->selectRaw(StudentEnrollment::dueSql().' as due_amount')->toBase(), 'd')
            ->where('due_amount', '>', 0)
            ->sum('due_amount');

        return [
            'this_month' => $net(EnrollmentPayment::where('paid_on', '>=', $monthStart)),
            'last_month' => $net(EnrollmentPayment::whereBetween('paid_on', [
                $monthStart->copy()->subMonth(), $monthStart->copy()->subDay(),
            ])),
            'due' => (float) $due,
            'per_month' => $months->map(fn (CarbonInterface $m) => (float) ($collected[$m->format('Y-m')] ?? 0))->all(),
            'recent' => EnrollmentPayment::query()
                ->cash()
                ->with('enrollment.student.profile')
                ->latest('paid_on')
                ->latest('id')
                ->limit(6)
                ->get(),
        ];
    }
}
