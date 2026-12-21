<?php

namespace App\Models;

use App\Enums\Certificate\Type;
use App\Enums\Payment\TransactionType;
use App\Enums\Student\EnrollmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** A student's enrollment, with the numbers printed on their certificates. */
class StudentEnrollment extends Model
{
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'student_profile_id',
        'institute_id',
        'course_id',
        'serial_no',
        'roll_no',
        'reg_no',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (StudentEnrollment $enrollment) {
            $enrollment->created_by ??= auth()->id();
        });

        static::updating(function (StudentEnrollment $enrollment) {
            if (auth()->check()) {
                $enrollment->updated_by = auth()->id();
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('enrollments')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /* ───────────────────────── Relations ───────────────────────── */

    public function student()
    {
        return $this->belongsTo(StudentProfile::class, 'student_profile_id');
    }

    public function institute()
    {
        return $this->belongsTo(Institute::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class)->withTrashed();
    }

    /** All certificate versions. */
    public function certificates()
    {
        return $this->hasMany(StudentCertificate::class);
    }

    /** Only the current version of each certificate type. */
    public function currentCertificates()
    {
        return $this->hasMany(StudentCertificate::class)->where('is_current', true);
    }

    /** Every transaction: fees, discounts, receipts, closings, refunds (voided ones left out). */
    public function transactions()
    {
        return $this->hasMany(EnrollmentPayment::class);
    }

    /** Payment receipts only: the money collected. */
    public function payments()
    {
        return $this->hasMany(EnrollmentPayment::class)->where('type', TransactionType::RECEIPT->value);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /* ───────────────────────── Helpers ───────────────────────── */

    /* ───────────────────────── Balances ─────────────────────────
     *
     *   due             = fees − discounts − receipts − closed (Enrollment Cancelled)
     *   refund payable  = refund requested − refunded
     *
     * Totals come from withTotals() columns when the query added them, else
     * from the loaded transactions, else from one grouped query.
     */

    /** @var array<string, float>|null type => total, from the grouped query */
    protected ?array $transactionTotals = null;

    /** Adds a total_<type> column per transaction type (voided left out). */
    public function scopeWithTotals(Builder $query): Builder
    {
        foreach (TransactionType::cases() as $type) {
            $query->withSum(['transactions as total_'.$type->value => fn ($q) => $q->where('type', $type->value)], 'amount');
        }

        return $query;
    }

    public function total(TransactionType ...$types): float
    {
        $sum = 0.0;
        foreach ($types as $type) {
            $column = 'total_'.$type->value;
            if (array_key_exists($column, $this->attributes)) {
                $sum += (float) $this->attributes[$column];
            } elseif ($this->relationLoaded('transactions')) {
                $sum += (float) $this->transactions->where('type', $type)->sum('amount');
            } else {
                $this->transactionTotals ??= $this->transactions()->toBase()
                    ->selectRaw('type, SUM(amount) as total')->groupBy('type')
                    ->pluck('total', 'type')->map(fn ($v) => (float) $v)->all();
                $sum += $this->transactionTotals[$type->value] ?? 0.0;
            }
        }

        return round($sum, 2);
    }

    /** All fees: course, admission, exam, re-issue… */
    public function feeTotal(): float
    {
        return $this->total(...TransactionType::fees());
    }

    public function discountTotal(): float
    {
        return $this->total(TransactionType::DISCOUNT);
    }

    /** Fees after discount. */
    public function payable(): float
    {
        return max(0, round($this->feeTotal() - $this->discountTotal(), 2));
    }

    /** Total collected (receipts). */
    public function paid(): float
    {
        return $this->total(TransactionType::RECEIPT);
    }

    /** Due closed with "Enrollment Cancelled". */
    public function closedAmount(): float
    {
        return $this->total(TransactionType::ENROLLMENT_CANCELLED);
    }

    public function due(): float
    {
        return max(0, round($this->payable() - $this->paid() - $this->closedAmount(), 2));
    }

    public function refundRequested(): float
    {
        return $this->total(TransactionType::REFUND_REQUEST);
    }

    public function refunded(): float
    {
        return $this->total(TransactionType::REFUND);
    }

    /** Refund still to pay back. */
    public function refundPayable(): float
    {
        return max(0, round($this->refundRequested() - $this->refunded(), 2));
    }

    /** How much more can be asked back: collected minus refunds already requested. */
    public function refundable(): float
    {
        return max(0, round($this->paid() - $this->refundRequested(), 2));
    }

    /** Collected minus refunded. */
    public function netPaid(): float
    {
        return round($this->paid() - $this->refunded(), 2);
    }

    public function isCancelled(): bool
    {
        return $this->status === EnrollmentStatus::CANCELLED;
    }

    /** Closing or refund entries tie the enrollment to Cancelled until they are voided. */
    public function hasCancellationEntries(): bool
    {
        return $this->closedAmount() > 0 || $this->refundRequested() > 0 || $this->refunded() > 0;
    }

    /** none (no fee), unpaid, partial, paid or closed (rest of the due closed on cancelling). */
    public function paymentStatus(): string
    {
        return match (true) {
            $this->payable() <= 0 => 'none',
            $this->due() <= 0 && $this->closedAmount() > 0 => 'closed',
            $this->due() <= 0 => 'paid',
            $this->paid() > 0 => 'partial',
            default => 'unpaid',
        };
    }

    /** SQL for the due of student_enrollments rows (voided transactions left out). */
    public static function dueSql(): string
    {
        return self::balanceSql(TransactionType::fees(), TransactionType::dueReducers());
    }

    /** SQL for the refund still to pay of student_enrollments rows. */
    public static function refundPayableSql(): string
    {
        return self::balanceSql([TransactionType::REFUND_REQUEST], [TransactionType::REFUND]);
    }

    /** (SELECT sum of $plus types − sum of $minus types) for the current student_enrollments row. */
    protected static function balanceSql(array $plus, array $minus): string
    {
        return '(SELECT COALESCE(SUM(CASE'
            .' WHEN type IN ('.TransactionType::sqlList($plus).') THEN amount'
            .' WHEN type IN ('.TransactionType::sqlList($minus).') THEN -amount'
            .' ELSE 0 END), 0) FROM enrollment_payments'
            .' WHERE enrollment_payments.student_enrollment_id = student_enrollments.id'
            .' AND enrollment_payments.deleted_at IS NULL)';
    }

    /** Current certificate of a type, e.g. $enrollment->certificateFor(Type::TEST). */
    public function certificateFor(Type|string $type): ?StudentCertificate
    {
        $type = $type instanceof Type ? $type : Type::from($type);

        return $this->currentCertificates->firstWhere('type', $type);
    }
}
