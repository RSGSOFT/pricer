-- Frontol 6 (Firebird): find a ware by GTIN / barcode, with its current price and stock.
-- Same logic as App\Services\Frontol\PriceRepository::findByBarcode(). Read-only.
-- Replace the barcode in the WHERE clause.
SELECT
    s.ID,
    s.CODE,
    s.MARK    AS ARTIKUL,
    s.NAME,
    b.BARCODE AS GTIN,
    b.FACTOR,                                   -- pack size the barcode stands for (1 = single item)
    -- Current price: newest PRICEDATA row already in effect (1899-12-30 = base price)
    (SELECT FIRST 1 pd.PRICE
       FROM REMAIN r
       JOIN PRICEDATA pd ON pd.REMAINID = r.ID
      WHERE r.WAREID = s.ID AND COALESCE(r.DELETED, 0) = 0
        AND pd.ACTDATETIME <= CURRENT_TIMESTAMP
      ORDER BY pd.ACTDATETIME DESC) AS PRICE,
    -- Stock: initial quantity (REMAIND.DTYPE = 1) minus everything else (sold)
    (SELECT COALESCE(SUM(CASE WHEN d.DTYPE = 1 THEN d.DELTA ELSE -d.DELTA END), 0)
       FROM REMAIN r
       JOIN REMAIND d ON d.REMAINID = r.ID
      WHERE r.WAREID = s.ID AND COALESCE(r.DELETED, 0) = 0) AS STOCK
FROM BARCODE b
JOIN SPRT s ON s.ID = b.WAREID AND COALESCE(s.DELETED, 0) = 0
WHERE b.BARCODE = '4780000000017'
  AND COALESCE(b.DELETED, 0) = 0;
