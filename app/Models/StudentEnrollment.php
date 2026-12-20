<?php

namespace App\Models;

use App\Enums\Certificate\Type;
use App\Enums\Student\EnrollmentStatus;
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
        'serial_no',
        'roll_no',
        'reg_no',
        'start_date',
        'end_date',
        'fee',
        'discount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'fee' => 'decimal:2',
            'discount' => 'decimal:2',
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

    /** Payments collected (voided ones are soft-deleted and left out). */
    public function payments()
    {
        return $this->hasMany(EnrollmentPayment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /* ───────────────────────── Helpers ───────────────────────── */

    /** Fee after discount. */
    public function payable(): float
    {
        return max(0, (float) $this->fee - (float) $this->discount);
    }

    /** Total collected. Uses withSum('payments', 'amount') when loaded. */
    public function paid(): float
    {
        return (float) match (true) {
            array_key_exists('payments_sum_amount', $this->getAttributes()) => $this->payments_sum_amount,
            $this->relationLoaded('payments') => $this->payments->sum('amount'),
            default => $this->payments()->sum('amount'),
        };
    }

    public function due(): float
    {
        return max(0, round($this->payable() - $this->paid(), 2));
    }

    /** none (no fee set), unpaid, partial or paid. */
    public function paymentStatus(): string
    {
        return match (true) {
            $this->payable() <= 0 => 'none',
            $this->due() <= 0 => 'paid',
            $this->paid() > 0 => 'partial',
            default => 'unpaid',
        };
    }

    /** Current certificate of a type, e.g. $enrollment->certificateFor(Type::TEST). */
    public function certificateFor(Type|string $type): ?StudentCertificate
    {
        $type = $type instanceof Type ? $type : Type::from($type);

        return $this->currentCertificates->firstWhere('type', $type);
    }
}
