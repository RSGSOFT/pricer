<?php

namespace App\Services\Frontol;

use PDO;
use Throwable;

/**
 * All settings of the price checker, edited on the /settings page. They live in
 * the SQLite file storage/app/settings.sqlite. It is created on the first start
 * from config/frontol.php (FRONTOL_* in .env, or the defaults); after that .env
 * is not used, except for a setting the file does not have yet.
 */
class SettingsStore
{
    public const KEYS = [
        'host', 'port', 'database', 'username', 'password', 'charset',
        'per_page', 'currency', 'price_decimals', 'clear_after', 'locale', 'theme',
        'scale_weight_prefix', 'scale_count_prefix',
    ];

    public static function path(): string
    {
        return storage_path('app/settings.sqlite');
    }

    public static function load(): array
    {
        if (!is_file(self::path())) {
            return self::importJson();
        }

        $data = [];
        foreach (self::db()->query('SELECT name, value FROM settings') as $row) {
            // Values are JSON, so numbers stay numbers.
            $data[$row['name']] = json_decode($row['value'], true);
        }

        return array_intersect_key($data, array_flip(self::KEYS));
    }

    public static function save(array $values): void
    {
        $db = self::db();
        $db->beginTransaction();
        $stmt = $db->prepare('INSERT OR REPLACE INTO settings (name, value) VALUES (?, ?)');
        foreach (array_intersect_key($values, array_flip(self::KEYS)) as $name => $value) {
            $stmt->execute([$name, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        }
        $db->commit();
    }

    /** Load the settings into config('frontol'), first storing any that are missing. */
    public static function applyToConfig(): void
    {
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

        if ($saved) {
            config(['frontol' => array_merge(config('frontol', []), $saved)]);
        }
    }

    private static function db(): PDO
    {
        $db = new PDO('sqlite:' . self::path(), null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        $db->exec('CREATE TABLE IF NOT EXISTS settings (name TEXT PRIMARY KEY, value TEXT NOT NULL)');

        return $db;
    }

    /** One-time move from frontol-settings.json, used by earlier versions. */
    private static function importJson(): array
    {
        $file = storage_path('app/frontol-settings.json');
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (!is_array($data)) {
            return [];
        }

        $data = array_intersect_key($data, array_flip(self::KEYS));
        self::save($data);
        @rename($file, $file . '.imported');

        return $data;
    }
}
