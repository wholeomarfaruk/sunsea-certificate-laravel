<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The payment system's on/off switch (Admin → Payments). Off hides fees and
 * payments everywhere and stops new collections; the data is kept, and
 * turning it back on brings everything back.
 */
class Payments
{
    public static function enabled(): bool
    {
        return filter_var(Setting::get('enabled', true, 'payments'), FILTER_VALIDATE_BOOL);
    }

    public static function setEnabled(bool $enabled): void
    {
        Setting::set('enabled', $enabled ? '1' : '0', 'payments');
    }

    /** May the signed-in user change an enrollment's fee and discount? */
    public static function canEditFee(): bool
    {
        return self::enabled() && (bool) auth()->user()?->can('payment.collect');
    }
}
