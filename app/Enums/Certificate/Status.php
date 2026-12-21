<?php

namespace App\Enums\Certificate;

enum Status: string
{
    case DRAFT = 'draft';
    case ISSUED = 'issued';
    case VOID = 'void';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::ISSUED => 'Issued',
            self::VOID => 'Void',
        };
    }

    /** Tailwind classes for the status badge. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::ISSUED => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::VOID => 'bg-red-50 text-red-700 ring-red-600/20',
        };
    }

    /** Whether the certificate can be shown on public verification. */
    public function isVerifiable(): bool
    {
        return $this === self::ISSUED;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
