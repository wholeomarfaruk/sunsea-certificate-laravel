<?php

namespace App\Enums\Certificate;

enum Type: string
{
    case TEST = 'test';
    case COURSE = 'course';
    case WELDER = 'welder';

    public function label(): string
    {
        return match ($this) {
            self::TEST => 'Test Certificate',
            self::COURSE => 'Course Certificate',
            self::WELDER => 'Welder Certificate',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
