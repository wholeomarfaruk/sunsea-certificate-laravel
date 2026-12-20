<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A training institute whose name / code / registration is printed on certificates. */
class Institute extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'registration_no',
        'license_no',
        'email',
        'phone',
        'address',
        'logo_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /* ───────────────────────── Relations ───────────────────────── */

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function logo()
    {
        return $this->belongsTo(File::class, 'logo_id');
    }

    /* ───────────────────────── Scopes ───────────────────────── */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('name');
    }
}
