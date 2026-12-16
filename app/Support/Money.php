<?php

namespace App\Support;

use NumberFormatter;

/**
 * Money in this application is stored in minor units — cents.
 *
 * Every template used to open-code the conversion (`$order->total_amount / 100`)
 * and the divisor lived in roughly thirty places, so any change of convention
 * would have had to be hunted down by hand. Formatting goes through here
 * instead.
 */
final class Money
{
    /**
     * Cached per currency: constructing a NumberFormatter is expensive enough
     * that doing it per row shows up on a table of a few hundred orders.
     */
    /** @var array<string, NumberFormatter> */
    private static array $formatters = [];

    /**
     * Render a minor-unit amount as a currency string, e.g. $12.50.
     */
    public static function format(int|float|string|null $amount, string $currency = 'USD'): string
    {
        // formatCurrency() is typed string|false; false only comes back if
        // the currency code is unknown, in which case the number still is.
        $formatted = self::formatter($currency)->formatCurrency(self::toMajorUnits($amount), $currency);

        return $formatted !== false ? $formatted : self::plain($amount);
    }

    /**
     * The same amount without a currency symbol, for input fields.
     */
    public static function plain(int|float|string|null $amount): string
    {
        return number_format(self::toMajorUnits($amount), 2, '.', '');
    }

    /**
     * Format into Cambodian Riel (KHR) at a standard rate of 4,100 KHR per USD.
     */
    public static function formatKhr(int|float|string|null $amount, int $rate = 4100): string
    {
        $khr = round(self::toMajorUnits($amount) * $rate);

        return number_format($khr).' ៛';
    }

    /**
     * Dual currency display (e.g. "$2.50 (10,250 ៛)").
     */
    public static function formatDual(int|float|string|null $amount, int $rate = 4100): string
    {
        return self::format($amount).' ('.self::formatKhr($amount, $rate).')';
    }

    /**
     * Signed, for statements where the direction of movement matters.
     */
    public static function signed(int|float|string|null $amount, string $currency = 'USD'): string
    {
        $major = self::toMajorUnits($amount);
        $formatted = self::format($major, $currency);

        return ($major < 0 ? '-' : '+').ltrim($formatted, '+');
    }

    /**
     * Convert minor units to major units.
     *
     * Rounded to the currency's minor precision so a long tail of stored values
     * cannot accumulate into a visibly wrong total.
     */
    public static function toMajorUnits(int|float|string|null $amount): float
    {
        return round((float) $amount / 100, 2);
    }

    /**
     * Convert a major-unit amount (a price typed by a human) to minor units.
     */
    public static function toMinorUnits(int|float|string|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private static function formatter(string $currency): NumberFormatter
    {
        return self::$formatters[$currency] ??= new NumberFormatter('en_US', NumberFormatter::CURRENCY);
    }
}
