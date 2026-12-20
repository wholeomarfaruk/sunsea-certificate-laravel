<?php

namespace App\Enums\Student;

enum EnrollmentStatus: string
{
    case ACTIVE = 'active';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::COMPLETED => 'Completed',
            self::CANCELLED => 'Cancelled',
        };
    }

    /** Tailwind classes for the status badge. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::ACTIVE => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::COMPLETED => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::CANCELLED => 'bg-red-50 text-red-700 ring-red-600/20',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
