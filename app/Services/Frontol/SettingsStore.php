<?php

namespace App\Services\Frontol;

/**
 * Settings saved from the /settings page. They are stored as JSON in
 * storage/app/frontol-settings.json and override the FRONTOL_* values
 * from .env, so nobody has to edit .env by hand.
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
        return storage_path('app/frontol-settings.json');
    }

    public static function load(): array
    {
        $file = self::path();
        if (!is_file($file)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($file), true);

        return is_array($data) ? array_intersect_key($data, array_flip(self::KEYS)) : [];
    }

    public static function save(array $values): void
    {
        $values = array_intersect_key($values, array_flip(self::KEYS));

        file_put_contents(
            self::path(),
            json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    /** Apply saved settings on top of config('frontol'). */
    public static function applyToConfig(): void
    {
        $saved = self::load();
        if ($saved) {
            config(['frontol' => array_merge(config('frontol', []), $saved)]);
        }
    }
}
