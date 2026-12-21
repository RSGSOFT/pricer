<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Frontol 6 Firebird database (read-only)
    |--------------------------------------------------------------------------
    |
    | Prices are read straight from Frontol's MAIN.GDB. Use a read-only
    | Firebird user if you can: this app never writes to Frontol tables.
    |
    | These values only fill the settings table (database/database.sqlite) on
    | the first start.
    | After that, change settings on the /settings page.
    |
    | host      Firebird server host (the PC running FirebirdServer).
    | port      Firebird port, 3050 by default (RemoteServicePort).
    | database  Path to MAIN.GDB as the *server* sees it, e.g. C:\Frontol\DB\MAIN.GDB
    | charset   Connection charset. UTF8 makes Firebird transcode the WIN1251
    |           data for us. If you set WIN1251, strings are converted in PHP.
    |
    */

    'host' => env('FRONTOL_DB_HOST', '127.0.0.1'),
    'port' => env('FRONTOL_DB_PORT', 3050),
    'database' => env('FRONTOL_DB_DATABASE', ''),
    'username' => env('FRONTOL_DB_USERNAME', 'SYSDBA'),
    'password' => env('FRONTOL_DB_PASSWORD', ''),
    'charset' => env('FRONTOL_DB_CHARSET', 'UTF8'),

    // Rows per page on the price list.
    'per_page' => (int) env('FRONTOL_PER_PAGE', 50),

    // Seconds after which the checker screen clears itself (0 = never).
    'clear_after' => (int) env('FRONTOL_CLEAR_AFTER', 15),

    // Two-digit prefixes of 13-digit barcodes printed by scales, each
    // ['prefix' => '22', 'name' => '...'], see App\Support\ScaleBarcode.
    'scale_prefixes' => [],

    // Show stock on the checker. When off, stock is not queried either.
    'show_qty' => (bool) env('FRONTOL_SHOW_QTY', true),

    // Show the minimum price on the checker. When off, it is not queried either.
    'show_min_price' => (bool) env('FRONTOL_SHOW_MIN_PRICE', false),

    // Display language (uz, kaa, ru, en, kk, tg, zh) and color theme, see App\Support\Appearance.
    'locale' => env('FRONTOL_LOCALE', 'uz'),
    'theme' => env('FRONTOL_THEME', 'ocean'),

    // Currency label shown next to prices.
    'currency' => env('FRONTOL_CURRENCY', "so'm"),

    // Decimals shown for prices.
    'price_decimals' => (int) env('FRONTOL_PRICE_DECIMALS', 2),
];
