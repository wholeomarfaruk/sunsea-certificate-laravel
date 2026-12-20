<?php

namespace App\Support;

use App\Models\Setting;
use NumberFormatter;

/** Amounts in the site currency (Site settings → Localization). */
class Money
{
    /** "৳ 12,500.00" — for the web pages. */
    public static function format(float|int|string|null $amount): string
    {
        $symbol = (string) Setting::get('currency_symbol', '৳', 'localization');

        return trim($symbol.' '.number_format((float) $amount, 2));
    }

    /** "BDT 12,500.00" — for PDFs, whose fonts lack symbols like ৳. */
    public static function plain(float|int|string|null $amount): string
    {
        return trim(self::code().' '.number_format((float) $amount, 2));
    }

    public static function code(): string
    {
        return (string) Setting::get('currency', 'BDT', 'localization');
    }

    /** "Twelve thousand five hundred taka only" (with poisha when there are any). */
    public static function words(float|int|string $amount): string
    {
        $amount = round((float) $amount, 2);
        $whole = (int) floor($amount);
        $fraction = (int) round(($amount - $whole) * 100);

        if (! class_exists(NumberFormatter::class)) {
            return number_format($amount, 2).' '.self::code().' only';
        }

        $spell = new NumberFormatter('en', NumberFormatter::SPELLOUT);
        $words = ucfirst(str_replace('-', ' ', (string) $spell->format($whole))).' '.(self::code() === 'BDT' ? 'taka' : self::code());
        if ($fraction > 0) {
            $words .= ' and '.str_replace('-', ' ', (string) $spell->format($fraction)).(self::code() === 'BDT' ? ' poisha' : ' cents');
        }

        return $words.' only';
    }

    /** Whole cents, so amounts compare exactly. */
    public static function cents(float|int|string|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
