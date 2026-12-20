<?php

namespace App\Models;

use App\Enums\Payment\Method;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Money collected against an enrollment. Create through PaymentService::collect(),
 * which checks the amount against the due and sets the receipt number.
 * Deleting (soft) voids the payment: it no longer counts towards "paid".
 */
class EnrollmentPayment extends Model
{
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'student_enrollment_id',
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
            'amount' => 'decimal:2',
            'paid_on' => 'date',
            'method' => Method::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (EnrollmentPayment $payment) {
            $payment->created_by ??= auth()->id();
            $payment->received_by ??= auth()->id();
        });

        // Receipt numbers follow the id, so two collectors never get the same one.
        static::created(function (EnrollmentPayment $payment) {
            $payment->receipt_no = 'MR-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
            $payment->saveQuietly();
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('payments')
            ->logOnly(['receipt_no', 'student_enrollment_id', 'amount', 'paid_on', 'method', 'reference', 'note'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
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

    /** Receipt number, or the student's name / ID / phone. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('receipt_no', 'LIKE', "%{$term}%")
            ->orWhere('reference', 'LIKE', "%{$term}%")
            ->orWhereHas('enrollment', fn (Builder $e) => $e
                ->where('roll_no', 'LIKE', "%{$term}%")
                ->orWhere('reg_no', 'LIKE', "%{$term}%")
                ->orWhereHas('student', fn (Builder $s) => $s->search($term))));
    }
}
