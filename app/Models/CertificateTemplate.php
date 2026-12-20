<?php

namespace App\Models;

use App\Enums\Certificate\Type;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;

/**
 * One certificate template per type (test / course / welder), assigned to the
 * courses that award it. Its design — background, fields, PDF layout and
 * versions — comes from resources/certificate-templates/{type}/ (see
 * CertificateSchema); the row only holds what admins set:
 *
 *  settings  — values printed on every certificate (signatures, QR, header…)
 *  is_active — inactive templates can't be used for new certificates
 */
class CertificateTemplate extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'type',
        'name',
        'settings',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => Type::class,
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /* ───────────────────────── Relations ───────────────────────── */

    /** Courses that award this certificate. */
    public function courses()
    {
        return $this->belongsToMany(Course::class, 'course_certificate_template')->withTimestamps();
    }

    public function certificates()
    {
        return $this->hasMany(StudentCertificate::class);
    }

    /* ───────────────────────── Scopes ───────────────────────── */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, Type|string $type): Builder
    {
        return $query->where('type', $type instanceof Type ? $type->value : $type);
    }

    /* ───────────────────────── Helpers ───────────────────────── */

    /** The template of a type, created on first use. */
    public static function for(Type $type): self
    {
        $template = static::withTrashed()->firstOrCreate(
            ['type' => $type->value],
            ['name' => $type->label(), 'is_active' => true]
        );

        if ($template->trashed()) {
            $template->restore();
        }

        return $template;
    }

    /** One template per type, in type order. */
    public static function allTypes(): Collection
    {
        return new Collection(array_map(fn (Type $type) => static::for($type), Type::cases()));
    }

    /** A template setting, e.g. $template->setting('institute_name'). Dot notation allowed. */
    public function setting(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->settings ?? [], $key, $default);
    }
}
