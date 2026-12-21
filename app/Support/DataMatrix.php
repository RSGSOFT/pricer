<?php

namespace App\Support;

/**
 * DataMatrix marking codes (water, cigarettes, ...). They are longer than 13
 * characters and hold the item GTIN plus a serial number:
 *
 *   010 GGGGGGGGGGGGG 21serial...   the usual code: 3-character sign, 13-digit GTIN
 *   0 GGGGGGGGGGGGG serial...       cigarette pack: no sign, 14-digit GTIN first
 */
class DataMatrix
{
    /** Longest text that may still be a plain barcode or article; marking codes have 29 characters or more. */
    private const MAX_PLAIN = 25;

    /** GTINs to look for, most likely first. Empty when the text is not a DataMatrix code. */
    public static function gtins(string $text): array
    {
        // Some scanners send a symbology identifier and/or a group separator first.
        $code = preg_replace('/^(\](d2|C1|Q3))?\x1d?/', '', trim($text));
        if (strlen($code) <= 13) {
            return [];
        }

        $gtins = [];
        if (preg_match('/^.{3}(\d{13})/s', $code, $m)) {
            $gtins[] = $m[1];
        }
        // The check digit tells a pack code from other digits that start with 0.
        if (preg_match('/^0(\d{13})/', $code, $m) && self::validCheckDigit($m[1])) {
            $gtins[] = $m[1];
        }

        // EAN-8 items are padded with zeros in the code but stored as 8 digits.
        foreach ($gtins as $gtin) {
            if (strpos($gtin, '00000') === 0) {
                $gtins[] = substr($gtin, 5);
            }
        }

        return $gtins;
    }

    /** True when the text can only be a DataMatrix code; it is too long to send to the database. */
    public static function isLong(string $text): bool
    {
        return strlen(trim($text)) > self::MAX_PLAIN && self::gtins($text) !== [];
    }

    private static function validCheckDigit(string $ean13): bool
    {
        $sum = 0;
        for ($i = 0; $i < 13; $i++) {
            $sum += (int) $ean13[$i] * ($i % 2 ? 3 : 1);
        }

        return $sum % 10 === 0;
    }
}
