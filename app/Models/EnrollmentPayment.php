<?php

namespace App\Models;

use App\Enums\Payment\Method;
use App\Enums\Payment\TransactionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * One enrollment transaction: a fee, discount, payment receipt, due closing,
 * refund request or refund (see TransactionType). Create through
 * PaymentService::record(), which checks the amount against the balances.
 *
 * Every entry gets one transaction number (TRX-000001) whatever its type;
 * flow is set from the type. Deleting (soft) voids the entry: it no longer
 * counts in any balance.
 */
class EnrollmentPayment extends Model
{
    use LogsActivity;
    use SoftDeletes;

    /** Net cash of a query: money in minus money out. */
    public const NET_SQL = "COALESCE(SUM(CASE WHEN flow = 'in' THEN amount WHEN flow = 'out' THEN -amount ELSE 0 END), 0)";

    protected $fillable = [
        'student_enrollment_id',
        'type',
        'amount',
        'paid_on',
        'method',
        'reference',
        'note',
        'received_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'amount' => 'decimal:2',
            'paid_on' => 'date',
            'method' => Method::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (EnrollmentPayment $payment) {
            $payment->type ??= TransactionType::RECEIPT;
            $payment->flow = $payment->type->flow();
        });

        static::creating(function (EnrollmentPayment $payment) {
            $payment->created_by ??= auth()->id();
            $payment->received_by ??= auth()->id();
        });

        // Numbers follow the id, so two users never get the same one.
        static::created(function (EnrollmentPayment $payment) {
            $payment->trx_no = 'TRX-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
            $payment->saveQuietly();
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('payments')
            ->logOnly(['trx_no', 'type', 'student_enrollment_id', 'amount', 'paid_on', 'method', 'reference', 'note'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /** Money in (+), money out (−) or nothing (0), for showing the amount. */
    public function signedAmount(): float
    {
        return match ($this->flow) {
            TransactionType::FLOW_IN => (float) $this->amount,
            TransactionType::FLOW_OUT => -(float) $this->amount,
            default => 0.0,
        };
    }

    /* ───────────────────────── Relations ───────────────────────── */

    public function enrollment()
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id')->withTrashed();
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /* ───────────────────────── Scopes ───────────────────────── */

    public function scopeOfType(Builder $query, TransactionType ...$types): Builder
    {
        return $query->whereIn('type', array_map(fn (TransactionType $t) => $t->value, $types));
    }

    /** Receipts and refunds: entries where money changed hands. */
    public function scopeCash(Builder $query): Builder
    {
        return $query->where('flow', '!=', TransactionType::FLOW_NONE);
    }

    /** Transaction number, reference, or the student's name / ID / phone / roll / reg. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('trx_no', 'LIKE', "%{$term}%")
            ->orWhere('reference', 'LIKE', "%{$term}%")
            ->orWhereHas('enrollment', fn (Builder $e) => $e
                ->where('roll_no', 'LIKE', "%{$term}%")
                ->orWhere('reg_no', 'LIKE', "%{$term}%")
                ->orWhereHas('student', fn (Builder $s) => $s->search($term))));
    }
}
