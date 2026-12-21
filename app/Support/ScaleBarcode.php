<?php

namespace App\Support;

/**
 * Label barcode printed by a scale, 13 digits:
 *
 *   PP IIIII QQQQQ C
 *
 * PP     prefix set on /settings, one for weighed items and one for counted items
 * IIIII  item GTIN: the 5-digit barcode stored in Frontol's BARCODE table
 * QQQQQ  weight or count on the label; not used, the checker shows the unit price
 * C      check digit
 */
class ScaleBarcode
{
    /**
     * The 5-digit item GTIN (leading zeros kept), or null when the text is not
     * a scale barcode. An empty prefix is switched off.
     */
    public static function gtin(string $barcode): ?string
    {
        if (!preg_match('/^(\d{2})(\d{5})\d{6}$/D', trim($barcode), $m)) {
            return null;
        }

        $prefixes = [
            (string) config('frontol.scale_weight_prefix'),
            (string) config('frontol.scale_count_prefix'),
        ];

        return in_array($m[1], $prefixes, true) ? $m[2] : null;
    }
}
