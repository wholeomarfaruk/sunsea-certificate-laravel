<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Student-only data for a master Profile.
 *
 * Name, email, phone, gender, date of birth, address, photo and status come
 * from the profile ($student->profile->display_name …). The 8-digit student
 * number is the code of the profile's "student" type assignment.
 *
 * Create a student with ProfileService::create($data, [student type]) and
 * then StudentProfile::create(['profile_id' => $profile->id, …]).
 */
class StudentProfile extends Model
{
    use LogsActivity;
    use SoftDeletes;

    /** profile_types.slug of the Student type. */
    public const PROFILE_TYPE = 'student';

    protected $fillable = [
        'profile_id',
        'father_name',
        'mother_name',
        'emergency_phone',
        'nid_number',
        'passport_number',
        'birth_certificate_number',
    ];

    protected static function booted(): void
    {
        static::creating(function (StudentProfile $student) {
            $student->created_by ??= auth()->id();
        });

        static::updating(function (StudentProfile $student) {
            if (auth()->check()) {
                $student->updated_by = auth()->id();
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('students')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /* ───────────────────────── Relations ───────────────────────── */

    public function profile()
    {
        return $this->belongsTo(Profile::class);
    }

    /** The profile's "student" type assignment; its `code` is the student number. */
    public function assignment()
    {
        return $this->hasOne(ProfileTypeAssignment::class, 'profile_id', 'profile_id')
            ->whereHas('type', fn (Builder $q) => $q->where('slug', self::PROFILE_TYPE));
    }

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function certificates()
    {
        return $this->hasManyThrough(StudentCertificate::class, StudentEnrollment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /* ───────────────────────── Scopes ───────────────────────── */

    /** Students whose profile is active. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereHas('profile', fn (Builder $q) => $q->active());
    }

    /** Search by student number, profile name / phone / email, or ID document number. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('nid_number', 'LIKE', "%{$term}%")
            ->orWhere('passport_number', 'LIKE', "%{$term}%")
            ->orWhere('birth_certificate_number', 'LIKE', "%{$term}%")
            ->orWhereHas('assignment', fn (Builder $a) => $a->where('code', 'LIKE', "%{$term}%"))
            ->orWhereHas('profile', fn (Builder $p) => $p
                ->where('display_name', 'LIKE', "%{$term}%")
                ->orWhere('phone', 'LIKE', "%{$term}%")
                ->orWhere('email', 'LIKE', "%{$term}%"))
        );
    }

    /** Find a student by their 8-digit number. */
    public function scopeWhereStudentNo(Builder $query, string $studentNo): Builder
    {
        return $query->whereHas('assignment', fn (Builder $a) => $a->where('code', $studentNo));
    }

    /* ───────────────────────── Helpers ───────────────────────── */

    /** 8-digit student number, e.g. "10100001" (load with ->with('assignment')). */
    public function studentNo(): ?string
    {
        return $this->assignment?->code;
    }

    public function name(): ?string
    {
        return $this->profile?->display_name;
    }
}
