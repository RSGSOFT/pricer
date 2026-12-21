<?php

namespace App\Services\Frontol;

use App\Support\DataMatrix;
use App\Support\ScaleBarcode;

/**
 * Read-only queries for wares and prices in the Frontol 6 database.
 *
 * How Frontol stores prices (Integrator guide §18.92, §18.103, §18.118):
 *   SPRT       wares and groups (ISWARE = 1 ware, 0 group)
 *   REMAIN     one row per ware + aspect values ("остаток"), WAREID -> SPRT.ID
 *   PRICEDATA  prices per REMAIN with ACTDATETIME (start of validity).
 *              The "Остаток" card price has ACTDATETIME = 30.12.1899 00:00.
 *              The till uses the price with the greatest ACTDATETIME that
 *              is not after "now".
 *   PRICELIST  price-list prices per ware (PRICEKINDID -> PRICEKIND)
 *   BARCODE    barcodes per ware (optionally per aspect values)
 */
class PriceRepository
{
    /** @var FrontolConnection */
    private $db;

    public function __construct(FrontolConnection $db)
    {
        $this->db = $db;
    }

    /** Current price: latest PRICEDATA row that is already in effect. */
    private const CURRENT_PRICE_SQL = '(SELECT FIRST 1 pd.PRICE FROM REMAIN r
            JOIN PRICEDATA pd ON pd.REMAINID = r.ID
            WHERE r.WAREID = s.ID AND COALESCE(r.DELETED, 0) = 0
              AND pd.ACTDATETIME <= CURRENT_TIMESTAMP
            ORDER BY pd.ACTDATETIME DESC)';

    /** The next scheduled price change, if any. */
    private const NEXT_PRICE_SQL = '(SELECT FIRST 1 pd.PRICE FROM REMAIN r
            JOIN PRICEDATA pd ON pd.REMAINID = r.ID
            WHERE r.WAREID = s.ID AND COALESCE(r.DELETED, 0) = 0
              AND pd.ACTDATETIME > CURRENT_TIMESTAMP
            ORDER BY pd.ACTDATETIME ASC)';

    private const NEXT_PRICE_DATE_SQL = '(SELECT FIRST 1 pd.ACTDATETIME FROM REMAIN r
            JOIN PRICEDATA pd ON pd.REMAINID = r.ID
            WHERE r.WAREID = s.ID AND COALESCE(r.DELETED, 0) = 0
              AND pd.ACTDATETIME > CURRENT_TIMESTAMP
            ORDER BY pd.ACTDATETIME ASC)';

    /**
     * Stock of one REMAIN row (alias r). Frontol keeps no quantity column;
     * REMAIND holds movements (§18.104): DTYPE 1 sets the initial quantity,
     * other rows change the "sold" quantity. Current = initial − sold.
     */
    private const REMAIN_STOCK_SQL = '(SELECT
            COALESCE(SUM(CASE WHEN d.DTYPE = 1 THEN d.DELTA ELSE 0 END), 0)
          - COALESCE(SUM(CASE WHEN d.DTYPE = 1 THEN 0 ELSE d.DELTA END), 0)
        FROM REMAIND d WHERE d.REMAINID = r.ID)';

    private const REMAIN_INITIAL_SQL = '(SELECT COALESCE(SUM(d.DELTA), 0) FROM REMAIND d
        WHERE d.REMAINID = r.ID AND d.DTYPE = 1)';

    private const REMAIN_SOLD_SQL = '(SELECT COALESCE(SUM(d.DELTA), 0) FROM REMAIND d
        WHERE d.REMAINID = r.ID AND d.DTYPE <> 1)';

    /** Total stock of a ware (alias s) over all its REMAIN rows. */
    private const WARE_STOCK_SQL = '(SELECT
            COALESCE(SUM(CASE WHEN d.DTYPE = 1 THEN d.DELTA ELSE 0 END), 0)
          - COALESCE(SUM(CASE WHEN d.DTYPE = 1 THEN 0 ELSE d.DELTA END), 0)
        FROM REMAIN r JOIN REMAIND d ON d.REMAINID = r.ID
        WHERE r.WAREID = s.ID AND COALESCE(r.DELETED, 0) = 0)';

    /** Stock is only calculated when it is shown ("Show stock" on /settings). */
    private function stockSql(string $sql): string
    {
        return config('frontol.show_qty') ? $sql : 'CAST(NULL AS INTEGER)';
    }

    /**
     * Price-checker search over one free-text field: barcode/GTIN, code,
     * article, name or exact current price.
     */
    public function search(string $query, int $limit = 50): array
    {
        $query = trim($query);
        // A marking code names one item: findByBarcode() finds it by GTIN.
        if ($query === '' || DataMatrix::isLong($query)) {
            return [];
        }

        $or = ['s.MARK = ?', 's.NAME CONTAINING ?'];
        $bindings = [$query, $query];

        if ($ids = $this->wareIdsByBarcode([$query])) {
            $or[] = 's.ID IN (' . implode(',', $ids) . ')';
        }

        if (ctype_digit($query) && strlen($query) <= 9) {
            $or[] = 's.CODE = ?';
            $bindings[] = (int) $query;
        }

        $asPrice = str_replace([' ', ','], ['', '.'], $query);
        // Slow: works out the current price of every ware. Longer numbers are barcodes, not prices.
        if (is_numeric($asPrice) && strlen($asPrice) <= 10) {
            // PDO has no decimal type: send text and let Firebird convert it.
            $or[] = self::CURRENT_PRICE_SQL . ' = CAST(CAST(? AS VARCHAR(40)) AS DOUBLE PRECISION)';
            $bindings[] = $asPrice;
        }

        $rows = $this->db->select(
            'SELECT FIRST ' . (int) $limit . '
                s.ID, s.CODE, s.MARK, s.NAME, s.FLAGS,
                ' . self::CURRENT_PRICE_SQL . ' AS PRICE,
                ' . $this->stockSql(self::WARE_STOCK_SQL) . ' AS STOCK
             FROM SPRT s
             WHERE s.ISWARE = 1 AND COALESCE(s.DELETED, 0) = 0
               AND (' . implode(' OR ', $or) . ')
             ORDER BY s.NAME',
            $bindings
        );

        // Exact barcode / code / article hits first.
        $exact = [];
        $rest = [];
        foreach ($rows as $row) {
            if ((string) $row['code'] === $query || (string) $row['mark'] === $query) {
                $exact[] = $row;
            } else {
                $rest[] = $row;
            }
        }

        return array_merge($exact, $rest);
    }

    /**
     * Paginated list of wares with current price.
     *
     * @return array{items: array, total: int}
     */
    public function paginate(?string $search, ?int $groupId, int $page, int $perPage): array
    {
        [$where, $bindings] = $this->buildFilters($search, $groupId);

        $total = (int) ($this->db->selectOne(
            "SELECT COUNT(*) AS cnt FROM SPRT s WHERE $where",
            $bindings
        )['cnt'] ?? 0);

        $skip = max(0, ($page - 1) * $perPage);

        $items = $this->db->select(
            'SELECT FIRST ' . (int) $perPage . ' SKIP ' . (int) $skip . '
                s.ID, s.CODE, s.MARK, s.NAME, s.PARENTID, g.NAME AS GROUP_NAME,
                ' . self::CURRENT_PRICE_SQL . ' AS PRICE,
                ' . self::NEXT_PRICE_SQL . ' AS NEXT_PRICE,
                ' . self::NEXT_PRICE_DATE_SQL . ' AS NEXT_PRICE_AT
             FROM SPRT s
             LEFT JOIN SPRT g ON g.ID = s.PARENTID
             WHERE ' . $where . '
             ORDER BY s.NAME',
            $bindings
        );

        return [
            'items' => $this->attachBarcodes($items),
            'total' => $total,
        ];
    }

    /** Ware groups (ISWARE = 0) for the filter dropdown. */
    public function groups(): array
    {
        return $this->db->select(
            'SELECT s.ID, s.CODE, s.NAME, s.HIERLEVEL FROM SPRT s
             WHERE s.ISWARE = 0 AND COALESCE(s.DELETED, 0) = 0
             ORDER BY s.NAME'
        );
    }

    public function find(int $id): ?array
    {
        $ware = $this->db->selectOne(
            'SELECT s.ID, s.CODE, s.MARK, s.NAME, s.TEXT, s.PARENTID, s.FLAGS,
                ' . (config('frontol.show_min_price') ? 's.MINPRICE,' : '') . '
                g.NAME AS GROUP_NAME,
                ' . self::CURRENT_PRICE_SQL . ' AS PRICE,
                ' . $this->stockSql(self::WARE_STOCK_SQL) . ' AS STOCK
             FROM SPRT s
             LEFT JOIN SPRT g ON g.ID = s.PARENTID
             WHERE s.ID = ? AND s.ISWARE = 1',
            [$id]
        );

        if (!$ware) {
            return null;
        }

        $ware = $this->attachBarcodes([$ware])[0];
        $ware['variants'] = $this->variants($id);

        return $ware;
    }

    /**
     * Look a ware up by scanned barcode and return it with the price for the matching aspect variant.
     * A scale label or DataMatrix code that is not stored as is, is looked up
     * by the GTIN inside it.
     */
    public function findByBarcode(string $barcode): ?array
    {
        $barcode = trim($barcode);
        if ($barcode === '') {
            return null;
        }

        $match = DataMatrix::isLong($barcode) ? null : $this->matchBarcode($barcode);

        if (!$match) {
            // Barcodes only: a scale label's 5 digits could equal another item's code.
            foreach ($this->embeddedGtins($barcode) as $gtin) {
                if ($match = $this->matchBarcode($gtin)) {
                    $barcode = $gtin;
                    break;
                }
            }
            if (!$match) {
                return null;
            }
        }

        $ware = $this->find((int) $match['wareid']);
        if (!$ware) {
            return null;
        }

        // Price of the variant the barcode points to, if it carries aspect values.
        $aspects = [];
        foreach ([1, 2, 3, 4, 5] as $i) {
            $aspects[$i] = (int) ($match['aspectvalue' . $i . 'id'] ?? 0);
        }

        if (array_sum($aspects) > 0) {
            foreach ($ware['variants'] as $variant) {
                if ($variant['aspect_ids'] === $aspects) {
                    $ware['price'] = $variant['price'];
                    $ware['stock'] = $variant['stock'];
                    $ware['scanned_variant'] = $variant['label'];
                    break;
                }
            }
        }

        $factor = isset($match['factor']) ? (float) $match['factor'] : 1.0;
        $ware['scanned_factor'] = $factor > 0 ? $factor : 1.0;
        $ware['scanned_barcode'] = $barcode;

        return $ware;
    }

    /** GTINs held inside a scale label or a DataMatrix code. */
    private function embeddedGtins(string $text): array
    {
        $gtin = ScaleBarcode::gtin($text);

        return $gtin !== null ? [$gtin] : DataMatrix::gtins($text);
    }

    private function matchBarcode(string $barcode): ?array
    {
        return $this->db->selectOne(
            'SELECT FIRST 1 b.WAREID, b.ASPECTVALUE1ID, b.ASPECTVALUE2ID, b.ASPECTVALUE3ID,
                b.ASPECTVALUE4ID, b.ASPECTVALUE5ID, b.FACTOR
             FROM BARCODE b
             JOIN SPRT s ON s.ID = b.WAREID AND COALESCE(s.DELETED, 0) = 0
             WHERE b.BARCODE = ? AND COALESCE(b.DELETED, 0) = 0',
            [$barcode]
        );
    }

    /** The ware whose code or article is exactly this text. */
    public function findByCode(string $value): ?array
    {
        $value = trim($value);
        $match = $value === '' || DataMatrix::isLong($value) ? null : $this->matchCodeOrArticle($value);

        return $match ? $this->find((int) $match['wareid']) : null;
    }

    /** Uses the index on BARCODE, unlike a condition inside a query over all wares. */
    private function wareIdsByBarcode(array $barcodes): array
    {
        $ids = [];
        foreach ($barcodes as $barcode) {
            foreach ($this->db->select(
                'SELECT FIRST 100 b.WAREID FROM BARCODE b WHERE b.BARCODE = ? AND COALESCE(b.DELETED, 0) = 0',
                [$barcode]
            ) as $row) {
                $ids[] = (int) $row['wareid'];
            }
        }

        return array_values(array_unique($ids));
    }

    private function matchCodeOrArticle(string $value): ?array
    {
        if (ctype_digit($value) && strlen($value) <= 9) {
            $row = $this->db->selectOne(
                'SELECT FIRST 1 s.ID AS WAREID FROM SPRT s
                 WHERE s.CODE = ? AND s.ISWARE = 1 AND COALESCE(s.DELETED, 0) = 0',
                [(int) $value]
            );
            if ($row) {
                return $row;
            }
        }

        return $this->db->selectOne(
            'SELECT FIRST 1 s.ID AS WAREID FROM SPRT s
             WHERE s.MARK = ? AND s.ISWARE = 1 AND COALESCE(s.DELETED, 0) = 0',
            [$value]
        );
    }

    /**
     * Each REMAIN row of a ware (aspect variant) with its current price and
     * full PRICEDATA history.
     */
    private function variants(int $wareId): array
    {
        $remains = $this->db->select(
            'SELECT r.ID, r.ASPECTVALUE1ID, r.ASPECTVALUE2ID, r.ASPECTVALUE3ID,
                r.ASPECTVALUE4ID, r.ASPECTVALUE5ID, r.ENTERPRISEID, r.USEREMAIN,
                ' . $this->stockSql(self::REMAIN_STOCK_SQL) . ' AS STOCK,
                ' . $this->stockSql(self::REMAIN_INITIAL_SQL) . ' AS INITIAL_QTY,
                ' . $this->stockSql(self::REMAIN_SOLD_SQL) . ' AS SOLD_QTY,
                a1.NAME AS A1, a2.NAME AS A2, a3.NAME AS A3, a4.NAME AS A4, a5.NAME AS A5
             FROM REMAIN r
             LEFT JOIN ASPVALUE a1 ON a1.ID = r.ASPECTVALUE1ID
             LEFT JOIN ASPVALUE a2 ON a2.ID = r.ASPECTVALUE2ID
             LEFT JOIN ASPVALUE a3 ON a3.ID = r.ASPECTVALUE3ID
             LEFT JOIN ASPVALUE a4 ON a4.ID = r.ASPECTVALUE4ID
             LEFT JOIN ASPVALUE a5 ON a5.ID = r.ASPECTVALUE5ID
             WHERE r.WAREID = ? AND COALESCE(r.DELETED, 0) = 0
             ORDER BY r.ID',
            [$wareId]
        );

        if (!$remains) {
            return [];
        }

        $history = $this->db->select(
            'SELECT pd.REMAINID, pd.PRICE, pd.ACTDATETIME,
                CASE WHEN pd.ACTDATETIME <= CURRENT_TIMESTAMP THEN 1 ELSE 0 END AS IN_EFFECT
             FROM PRICEDATA pd
             WHERE pd.REMAINID IN (' . implode(',', array_map('intval', array_column($remains, 'id'))) . ')
             ORDER BY pd.ACTDATETIME DESC'
        );

        $byRemain = [];
        foreach ($history as $row) {
            $byRemain[$row['remainid']][] = $row;
        }

        $variants = [];
        foreach ($remains as $r) {
            $rows = $byRemain[$r['id']] ?? [];
            $current = null;
            foreach ($rows as &$row) {
                $row['is_base'] = strpos((string) $row['actdatetime'], '1899-12-30') === 0;
                $row['is_current'] = false;
                if ($current === null && (int) $row['in_effect'] === 1) {
                    $row['is_current'] = true;
                    $current = $row['price'];
                }
            }
            unset($row);

            $labels = array_filter([$r['a1'], $r['a2'], $r['a3'], $r['a4'], $r['a5']], 'strlen');

            $aspectIds = [];
            foreach ([1, 2, 3, 4, 5] as $i) {
                $aspectIds[$i] = (int) ($r['aspectvalue' . $i . 'id'] ?? 0);
            }

            $variants[] = [
                'remain_id' => $r['id'],
                'label' => $labels ? implode(' / ', $labels) : null,
                'aspect_ids' => $aspectIds,
                'enterprise_id' => $r['enterpriseid'],
                'stock' => $r['stock'],
                'initial_qty' => $r['initial_qty'],
                'sold_qty' => $r['sold_qty'],
                'price' => $current,
                'history' => $rows,
            ];
        }

        return $variants;
    }

    private function buildFilters(?string $search, ?int $groupId): array
    {
        $where = ['s.ISWARE = 1', 'COALESCE(s.DELETED, 0) = 0'];
        $bindings = [];

        if ($groupId) {
            $where[] = 's.PARENTID = ?';
            $bindings[] = $groupId;
        }

        $search = trim((string) $search);
        if ($search !== '') {
            $or = [];
            $barcodes = $this->embeddedGtins($search);

            if (!DataMatrix::isLong($search)) {
                $or = ['s.NAME CONTAINING ?', 's.MARK CONTAINING ?'];
                array_push($bindings, $search, $search);
                $barcodes[] = $search;
            }

            if (ctype_digit($search) && strlen($search) <= 9) {
                $or[] = 's.CODE = ?';
                $bindings[] = (int) $search;
            }

            if ($ids = $this->wareIdsByBarcode($barcodes)) {
                $or[] = 's.ID IN (' . implode(',', $ids) . ')';
            }

            $where[] = $or ? '(' . implode(' OR ', $or) . ')' : '1 = 0';
        }

        return [implode(' AND ', $where), $bindings];
    }

    private function attachBarcodes(array $wares): array
    {
        if (!$wares) {
            return $wares;
        }

        $ids = array_map(function ($w) {
            return (int) $w['id'];
        }, $wares);

        $rows = $this->db->select(
            'SELECT b.WAREID, b.BARCODE FROM BARCODE b
             WHERE b.WAREID IN (' . implode(',', $ids) . ') AND COALESCE(b.DELETED, 0) = 0
             ORDER BY b.ID'
        );

        $map = [];
        foreach ($rows as $row) {
            $map[$row['wareid']][] = $row['barcode'];
        }

        foreach ($wares as &$ware) {
            $ware['barcodes'] = $map[$ware['id']] ?? [];
        }

        return $wares;
    }
}
