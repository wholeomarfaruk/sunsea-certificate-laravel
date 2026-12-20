<?php

namespace App\Livewire\Admin\Payments;

use App\Enums\Payment\Method;
use App\Enums\Student\EnrollmentStatus;
use App\Models\EnrollmentPayment;
use App\Models\StudentEnrollment;
use App\Support\Payments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin → Payments. "Payments" lists the money collected (filter by date,
 * method, student); "Dues" lists enrollments that still owe part of their fee.
 * Payments are collected from the student's page.
 *
 * The payment system can be turned off in Site Settings → Payments
 * (payment.settings); while it is off only those users can open this page.
 */
class PaymentList extends Component
{
    use WithPagination;

    #[Url(except: 'payments')]
    public string $tab = 'payments';

    #[Url(except: '')]
    public string $search = '';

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
        if (in_array($property, ['search', 'method', 'from', 'to', 'voided'], true)) {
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
        $this->tab = in_array($tab, ['payments', 'dues'], true) ? $tab : 'payments';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'method', 'from', 'to', 'voided']);
        $this->resetPage();
    }

    protected function payments(): Builder
    {
        return EnrollmentPayment::query()
            ->when($this->voided, fn ($q) => $q->onlyTrashed())
            ->search($this->search)
            ->when(Method::tryFrom($this->method), fn ($q, $m) => $q->where('method', $m))
            ->when($this->date($this->from), fn ($q, $d) => $q->whereDate('paid_on', '>=', $d))
            ->when($this->date($this->to), fn ($q, $d) => $q->whereDate('paid_on', '<=', $d));
    }

    /** Enrollments (not cancelled) whose fee after discount is more than what was collected. */
    protected function dues(): Builder
    {
        $paid = DB::table('enrollment_payments')
            ->selectRaw('COALESCE(SUM(amount), 0)')
            ->whereColumn('student_enrollment_id', 'student_enrollments.id')
            ->whereNull('deleted_at');
        $due = '(student_enrollments.fee - student_enrollments.discount - ('.$paid->toSql().'))';

        return StudentEnrollment::query()
            ->select('student_enrollments.*')
            ->selectRaw("{$due} as due_amount")
            ->where('status', '!=', EnrollmentStatus::CANCELLED->value)
            ->whereRaw("{$due} > 0")
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn (Builder $e) => $e
                ->where('roll_no', 'LIKE', '%'.trim($this->search).'%')
                ->orWhere('reg_no', 'LIKE', '%'.trim($this->search).'%')
                ->orWhereHas('student', fn (Builder $s) => $s->search($this->search))));
    }

    protected function date(string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }

    public function render(): mixed
    {
        abort_unless(self::canOpen(), 403);

        $today = local_time(now())->format('Y-m-d');
        $monthStart = local_time(now())->startOfMonth()->format('Y-m-d');
        $dues = $this->dues();

        $stats = [
            'today' => (float) EnrollmentPayment::whereDate('paid_on', $today)->sum('amount'),
            'month' => (float) EnrollmentPayment::whereDate('paid_on', '>=', $monthStart)->sum('amount'),
            'due' => (float) DB::query()->fromSub((clone $dues)->toBase(), 'd')->sum('due_amount'),
            'due_count' => (clone $dues)->count(),
        ];

        $relations = ['student.profile.types', 'student.profile.avatar', 'institute', 'currentCertificates.course'];

        if ($this->tab === 'dues') {
            $rows = $dues->with($relations)->withSum('payments', 'amount')->orderByDesc('due_amount')->paginate(20);
        } else {
            $filtered = $this->payments();
            $stats['filtered'] = (float) (clone $filtered)->sum('amount');
            $stats['filtered_count'] = (clone $filtered)->count();
            $rows = $filtered
                ->with(['receiver:id,name', ...array_map(fn ($r) => "enrollment.{$r}", $relations)])
                ->orderByDesc('paid_on')->orderByDesc('id')
                ->paginate(20);
        }

        return view('livewire.admin.payments.payment-list', [
            'rows' => $rows,
            'stats' => $stats,
            'methods' => Method::cases(),
            'enabled' => Payments::enabled(),
            'canSettings' => auth()->user()->can('payment.settings'),
        ])->layout('layouts.admin.admin');
    }
}
