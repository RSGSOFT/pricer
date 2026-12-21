<?php

namespace App\Services\Frontol;

/**
 * Frontol's own barcode templates: table INTBARCS (Integrator guide §18.76).
 * Each has a name, a range of prefixes and a barcode length.
 */
class BarcodeTemplates
{
    /**
     * Prefixes the price checker can use: 2 digits, 13-digit barcodes.
     *
     * @return array{prefixes: array, skipped: string[]} skipped: names of other templates
     */
    public static function prefixes(FrontolConnection $db): array
    {
        $prefixes = [];
        $skipped = [];

        foreach ($db->select('SELECT * FROM INTBARCS') as $row) {
            if (!empty($row['deleted'])) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $from = trim((string) ($row['prefixbeg'] ?? ''));
            $to = trim((string) ($row['prefixend'] ?? ''));
            $to = $to === '' ? $from : $to;
            $length = (int) ($row['length'] ?? 0);

            if (!preg_match('/^\d{2}$/D', $from) || !preg_match('/^\d{2}$/D', $to) || !in_array($length, [0, 13], true)) {
                $skipped[] = trim($name . ' (' . ($from === $to ? $from : $from . '–' . $to) . ')');
                continue;
            }

            for ($i = (int) $from; $i <= (int) $to; $i++) {
                $prefix = sprintf('%02d', $i);
                $prefixes[$prefix] = $prefixes[$prefix] ?? ['prefix' => $prefix, 'name' => $name];
            }
        }

        // String keys such as "22" become integers, so sort by value.
        usort($prefixes, function ($a, $b) {
            return strcmp($a['prefix'], $b['prefix']);
        });

        return ['prefixes' => $prefixes, 'skipped' => $skipped];
    }
}
