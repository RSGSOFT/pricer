<?php

namespace App\Support;

use Carbon\Carbon;

class Price
{
    public static function format($value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return number_format((float) $value, config('frontol.price_decimals'), '.', ' ');
    }

    /** Quantity: up to 3 decimals, trailing zeros trimmed. */
    public static function qty($value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $s = number_format((float) $value, 3, '.', ' ');

        return rtrim(rtrim($s, '0'), '.');
    }

    public static function currency(): string
    {
        return config('frontol.currency');
    }

    /** Frontol stores the base ("Остаток") price with date 30.12.1899. */
    public static function date($value): string
    {
        if (!$value) {
            return '';
        }

        if (strpos((string) $value, '1899-12-30') === 0) {
            return __('ui.base_price');
        }

        try {
            return Carbon::parse($value)->format('d.m.Y H:i');
        } catch (\Throwable $e) {
            return (string) $value;
        }
    }
}
