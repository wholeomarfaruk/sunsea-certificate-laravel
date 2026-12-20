<?php

namespace App\Models;

use App\Enums\Certificate\Status;
use App\Enums\Certificate\Type;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Filled-in certificate for an enrollment. Edits create a new `version`;
 * only one row per (enrollment, type) has is_current = true.
 */
class StudentCertificate extends Model
{
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'student_enrollment_id',
        'course_id',
        'certificate_template_id',
        'type',
        'status',
        'data',
        'version',
        'template_version',
        'is_current',
        'issued_at',
        'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => Type::class,
            'status' => Status::class,
            'data' => 'array',
            'version' => 'integer',
            'is_current' => 'boolean',
            'issued_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (StudentCertificate $certificate) {
            $certificate->uuid ??= (string) Str::uuid();
            $certificate->created_by ??= auth()->id();
        });

        static::updating(function (StudentCertificate $certificate) {
            if (auth()->check()) {
                $certificate->updated_by = auth()->id();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('certificates')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /* ───────────────────────── Relations ───────────────────────── */

    public function enrollment()
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class)->withTrashed();
    }

    public function template()
    {
        return $this->belongsTo(CertificateTemplate::class, 'certificate_template_id');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /* ───────────────────────── Scopes ───────────────────────── */

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    public function scopeOfType(Builder $query, Type|string $type): Builder
    {
        return $query->where('type', $type instanceof Type ? $type->value : $type);
    }

    /** Certificates that may be shown on public verification (issued or legacy). */
    public function scopeVerifiable(Builder $query): Builder
    {
        return $query->whereIn('status', [Status::ISSUED->value, Status::LEGACY->value]);
    }

    /* ───────────────────────── Helpers ───────────────────────── */

    /** A value from the certificate data, e.g. $certificate->field('grade'). */
    public function field(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->data ?? [], $key, $default);
    }
}
