<?php

namespace App\Enums\Payment;

enum Method: string
{
    case CASH = 'cash';
    case BKASH = 'bkash';
    case NAGAD = 'nagad';
    case ROCKET = 'rocket';
    case BANK = 'bank';
    case CARD = 'card';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::CASH => 'Cash',
            self::BKASH => 'bKash',
            self::NAGAD => 'Nagad',
            self::ROCKET => 'Rocket',
            self::BANK => 'Bank',
            self::CARD => 'Card',
            self::OTHER => 'Other',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::CASH => 'bx-money',
            self::BKASH, self::NAGAD, self::ROCKET => 'bx-mobile-alt',
            self::BANK => 'bx-building-house',
            self::CARD => 'bx-credit-card',
            self::OTHER => 'bx-wallet',
        };
    }

    /** Cash needs no reference; the others usually have a transaction / cheque number. */
    public function needsReference(): bool
    {
        return $this !== self::CASH;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
