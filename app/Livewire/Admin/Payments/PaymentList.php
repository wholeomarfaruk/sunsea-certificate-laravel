<?php

namespace App\Livewire\Admin\Payments;

use App\Enums\Payment\Method;
use App\Enums\Payment\TransactionType;
use App\Models\EnrollmentPayment;
use App\Models\StudentEnrollment;
use App\Support\Payments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin → Payments.
 *   Transactions    every fee, discount, receipt, due closing and refund
 *                   (filter by type, method, date, student)
 *   Dues            enrollments that still owe money (cancelled ones too,
 *                   when their due was kept)
 *   Refund payable  enrollments with a refund still to pay back
 * Transactions are recorded from the student's page.
 *
 * The payment system can be turned off in Site Settings → Payments
 * (payment.settings); while it is off only those users can open this page.
 */
class PaymentList extends Component
{
    use WithPagination;

    protected const TABS = ['payments', 'dues', 'refunds'];

    #[Url(except: 'payments')]
    public string $tab = 'payments';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $method = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(except: false)]
    public bool $voided = false;

    public function updating($property): void
    {
        if (in_array($property, ['search', 'type', 'method', 'from', 'to', 'voided'], true)) {
            $this->resetPage();
        }
    }

    public static function canOpen(): bool
    {
        $user = auth()->user();

        return (bool) $user && ($user->can('payment.settings') || (Payments::enabled() && $user->can('payment.view')));
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, self::TABS, true) ? $tab : 'payments';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'type', 'method', 'from', 'to', 'voided']);
        $this->resetPage();
    }

    protected function transactions(): Builder
    {
        return EnrollmentPayment::query()
            ->when($this->voided, fn ($q) => $q->onlyTrashed())
            ->search($this->search)
            ->when(TransactionType::tryFrom($this->type), fn ($q, $t) => $q->ofType($t))
            ->when(Method::tryFrom($this->method), fn ($q, $m) => $q->where('method', $m->value))
            ->when($this->date($this->from), fn ($q, $d) => $q->whereDate('paid_on', '>=', $d))
            ->when($this->date($this->to), fn ($q, $d) => $q->whereDate('paid_on', '<=', $d));
    }

    /** Enrollments whose fees after discount are more than what was collected or closed. */
    protected function dues(): Builder
    {
        return $this->balanceQuery(StudentEnrollment::dueSql());
    }

    /** Enrollments with a refund requested and not yet paid back. */
    protected function refunds(): Builder
    {
        return $this->balanceQuery(StudentEnrollment::refundPayableSql());
    }

    /** Enrollments whose balance (SQL) is above zero, as balance_amount, with the student search. */
    protected function balanceQuery(string $balance): Builder
    {
        $term = trim($this->search);

        return StudentEnrollment::query()
            ->select('student_enrollments.*')
            ->selectRaw("{$balance} as balance_amount")
            ->whereRaw("{$balance} > 0")
            ->when($term !== '', fn ($q) => $q->where(fn (Builder $e) => $e
                ->where('roll_no', 'LIKE', "%{$term}%")
                ->orWhere('reg_no', 'LIKE', "%{$term}%")
                ->orWhereHas('student', fn (Builder $s) => $s->search($term))));
    }

    protected function date(string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }

    /** Sum of a flow (in / out) on a query. */
    protected function flowSum(Builder $query, string $flow): float
    {
        return (float) (clone $query)->where('flow', $flow)->sum('amount');
    }

    public function render(): mixed
    {
        abort_unless(self::canOpen(), 403);

        $today = local_time(now())->format('Y-m-d');
        $monthStart = local_time(now())->startOfMonth()->format('Y-m-d');
        $dues = $this->dues();
        $refunds = $this->refunds();
        $todays = EnrollmentPayment::query()->whereDate('paid_on', $today);

        $stats = [
            'today_in' => $this->flowSum($todays, TransactionType::FLOW_IN),
            'today_out' => $this->flowSum($todays, TransactionType::FLOW_OUT),
            'month_net' => (float) EnrollmentPayment::whereDate('paid_on', '>=', $monthStart)->selectRaw(EnrollmentPayment::NET_SQL.' as net')->value('net'),
            'due' => (float) DB::query()->fromSub((clone $dues)->toBase(), 'd')->sum('balance_amount'),
            'due_count' => (clone $dues)->count(),
            'refund' => (float) DB::query()->fromSub((clone $refunds)->toBase(), 'r')->sum('balance_amount'),
            'refund_count' => (clone $refunds)->count(),
        ];

        $relations = ['student.profile.types', 'student.profile.avatar', 'institute', 'currentCertificates.course'];

        if ($this->tab === 'dues' || $this->tab === 'refunds') {
            $rows = ($this->tab === 'dues' ? $dues : $refunds)
                ->with($relations)->withTotals()
                ->orderByDesc('balance_amount')->paginate(20);
        } else {
            $filtered = $this->transactions();
            $stats['filtered_count'] = (clone $filtered)->count();
            $stats['filtered_in'] = $this->flowSum($filtered, TransactionType::FLOW_IN);
            $stats['filtered_out'] = $this->flowSum($filtered, TransactionType::FLOW_OUT);
            $stats['filtered_total'] = (float) (clone $filtered)->sum('amount');
            $rows = $filtered
                ->with(['receiver:id,name', ...array_map(fn ($r) => "enrollment.{$r}", $relations)])
                ->orderByDesc('paid_on')->orderByDesc('id')
                ->paginate(20);
        }

        return view('livewire.admin.payments.payment-list', [
            'rows' => $rows,
            'stats' => $stats,
            'types' => TransactionType::cases(),
            'methods' => Method::cases(),
            'enabled' => Payments::enabled(),
            'canSettings' => auth()->user()->can('payment.settings'),
        ])->layout('layouts.admin.admin');
    }
}
