<?php

namespace App\Services\Frontol;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;
use Throwable;

/**
 * All settings of the price checker, edited on the /settings page. They are
 * records in Laravel's database (database/database.sqlite), in the tables
 * created by `php artisan migrate`:
 *
 *   settings        one record per setting, value as JSON
 *   scale_prefixes  one record per scale barcode prefix
 *
 * A setting without a record gets one on the next start from config/frontol.php
 * (FRONTOL_* in .env, or the defaults). After that .env is not used for it.
 */
class SettingsStore
{
    public const KEYS = [
        'host', 'port', 'database', 'username', 'password', 'charset',
        'per_page', 'currency', 'price_decimals', 'clear_after', 'locale', 'theme',
        'show_qty', 'show_min_price', 'scale_prefixes',
    ];

    /** False until `php artisan migrate` has created the tables. */
    public static function ready(): bool
    {
        try {
            return Schema::hasTable('settings') && Schema::hasTable('scale_prefixes');
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    public static function load(): array
    {
        $data = [];
        foreach (DB::table('settings')->pluck('value', 'name') as $name => $value) {
            // Values are JSON, so numbers stay numbers.
            $data[$name] = json_decode($value, true);
        }

        $data['scale_prefixes'] = DB::table('scale_prefixes')->orderBy('prefix')->get(['prefix', 'name'])
            ->map(function ($row) {
                return (array) $row;
            })->all();

        return array_intersect_key($data, array_flip(self::KEYS));
    }

    /** Saves the given settings and keeps the others. A prefix list replaces all stored prefixes. */
    public static function save(array $values): void
    {
        $values = array_intersect_key($values, array_flip(self::KEYS));

        DB::transaction(function () use ($values) {
            if (isset($values['scale_prefixes'])) {
                DB::table('scale_prefixes')->delete();
                DB::table('scale_prefixes')->insert($values['scale_prefixes']);
                unset($values['scale_prefixes']);
            }

            foreach ($values as $name => $value) {
                DB::table('settings')->updateOrInsert(
                    ['name' => $name],
                    ['value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
                );
            }
        });
    }

    /** Load the settings into config('frontol'), first storing any that are missing. */
    public static function applyToConfig(): void
    {
        if (!self::ready()) {
            return;
        }

        try {
            $saved = self::load();
            $missing = array_diff_key(array_intersect_key(config('frontol', []), array_flip(self::KEYS)), $saved);
            if ($missing) {
                self::save($missing);
            }
        } catch (Throwable $e) {
            // Keep the site (and /settings) reachable on the default values.
            report($e);

            return;
        }

        config(['frontol' => array_merge(config('frontol', []), $saved)]);
    }

    /**
     * Earlier versions kept the settings in files under storage/app. Called once,
     * by the migration that creates the tables; the files are then renamed.
     */
    public static function importOldFiles(): void
    {
        $sqlite = storage_path('app/settings.sqlite');
        $json = storage_path('app/frontol-settings.json');

        if (is_file($sqlite)) {
            $file = $sqlite;
            $old = new PDO('sqlite:' . $sqlite, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $data = array_map(function ($value) {
                return json_decode($value, true);
            }, $old->query('SELECT name, value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR));
            $old = null; // Windows cannot rename an open file.
        } elseif (is_file($json)) {
            $file = $json;
            $data = json_decode((string) file_get_contents($json), true);
        } else {
            return;
        }

        if (!is_array($data)) {
            return;
        }

        // They had two separate prefix settings instead of a list.
        $prefixes = array_unique(array_filter([$data['scale_weight_prefix'] ?? '', $data['scale_count_prefix'] ?? '']));
        $data['scale_prefixes'] = array_map(function ($prefix) {
            return ['prefix' => $prefix, 'name' => ''];
        }, array_values($prefixes));

        self::save($data);
        @rename($file, $file . '.imported');
    }
}
