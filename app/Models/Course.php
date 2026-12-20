<?php

namespace App\Models;

use App\Enums\Certificate\Type;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /* ───────────────────────── Relations ───────────────────────── */

    /** Certificate templates this course awards. */
    public function certificateTemplates()
    {
        return $this->belongsToMany(CertificateTemplate::class, 'course_certificate_template')->withTimestamps();
    }

    public function certificates()
    {
        return $this->hasMany(StudentCertificate::class);
    }

    /* ───────────────────────── Scopes ───────────────────────── */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    /* ───────────────────────── Helpers ───────────────────────── */

    /** This course's template for a certificate type, e.g. $course->templateFor(Type::TEST). */
    public function templateFor(Type|string $type): ?CertificateTemplate
    {
        $type = $type instanceof Type ? $type : Type::from($type);

        return $this->certificateTemplates->firstWhere('type', $type);
    }
}
