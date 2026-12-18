# Frontol price checker

Laravel 8 (PHP 7.3) app that reads ware prices straight from a Frontol 6 Firebird
database (`MAIN.GDB`), read-only.

## Pages

- `/` retail price checker: one field searches by GTIN/barcode, name, code, article or exact price.
  The info block shows GTINs, name, code, article, price, stock, variants and scheduled price changes.
- `/prices` full price list with paging and group filter.
- `/settings` database connection and display options (no login; keep the site on the LAN).
  Saved to `storage/app/frontol-settings.json`, overriding `FRONTOL_*` in `.env`.

Stock = sum of REMAIND rows with DTYPE 1 (initial) minus the other rows (sold), per §18.104.

## Setup

1. Enable `extension = pdo_firebird` in php.ini (OSPanel: `D:\OSPanel\config\PHP-7.3\default\templates\php.ini`).
   `fbclient.dll` must sit next to `php.exe`.
2. Fill in `.env`:

   ```
   FRONTOL_DB_HOST=127.0.0.1
   FRONTOL_DB_PORT=3050
   FRONTOL_DB_DATABASE=D:\bases\frontol\MAIN.GDB   # no quotes around Windows paths
   FRONTOL_DB_USERNAME=SYSDBA
   FRONTOL_DB_PASSWORD=...
   FRONTOL_DB_CHARSET=UTF8                         # or WIN1251, converted in PHP
   ```
3. `php artisan config:clear`, then open the site (OSPanel domain or `php artisan serve`).

## How prices are read (Frontol integrator guide §18)

| Table | Role |
|-------|------|
| `SPRT` | wares (`ISWARE=1`) and groups (`ISWARE=0`) |
| `REMAIN` | one row per ware and aspect variant |
| `PRICEDATA` | prices per `REMAIN` with `ACTDATETIME`; 30.12.1899 = base price |
| `PRICELIST` / `PRICEKIND` | price-list prices |
| `BARCODE` | barcodes, optionally tied to aspect values |

The current price is the `PRICEDATA` row with the latest `ACTDATETIME` that is not in the
future, which is the same rule the till uses (§18.92).

Code: `app/Services/Frontol/PriceRepository.php` (SQL), `FrontolConnection.php` (PDO).
Nothing is ever written to the Frontol database; a read-only Firebird user is recommended.
