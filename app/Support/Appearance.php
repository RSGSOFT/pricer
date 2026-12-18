<?php

namespace App\Support;

/**
 * Display languages and color themes that can be chosen on /settings.
 * Translations live in resources/lang/{code}/ui.php.
 */
class Appearance
{
    /** Language code => its own name. */
    public const LOCALES = [
        'uz' => 'Oʻzbekcha',
        'kaa' => 'Qaraqalpaqsha',
        'ru' => 'Русский',
        'en' => 'English',
        'kk' => 'Қазақша',
        'tg' => 'Тоҷикӣ',
        'zh' => '中文',
    ];

    /** Value for <html lang>. */
    public const HTML_LANG = [
        'uz' => 'uz-Latn', 'kaa' => 'kaa', 'ru' => 'ru', 'en' => 'en',
        'kk' => 'kk', 'tg' => 'tg', 'zh' => 'zh-Hans',
    ];

    /**
     * Color themes. Each is a set of CSS variables used by every page.
     * bg/panel/text/muted/line: page surfaces; accent: buttons and links;
     * hero1/hero2: search band gradient; price1/price2/price-text: the big price tile.
     */
    public const THEMES = [
        'ocean' => ['name' => 'Ocean Blue', 'bg' => '#f5f6f8', 'panel' => '#ffffff', 'text' => '#1d2330', 'muted' => '#6b7280', 'line' => '#e5e7eb',
            'accent' => '#2563eb', 'accent-soft' => '#eff4ff', 'hero1' => '#1e3a8a', 'hero2' => '#2563eb', 'price1' => '#1d4ed8', 'price2' => '#3b82f6', 'price-text' => '#ffffff'],
        'emerald' => ['name' => 'Emerald', 'bg' => '#f3f7f5', 'panel' => '#ffffff', 'text' => '#12261e', 'muted' => '#5f7268', 'line' => '#dfe9e3',
            'accent' => '#059669', 'accent-soft' => '#e7f8f1', 'hero1' => '#064e3b', 'hero2' => '#059669', 'price1' => '#047857', 'price2' => '#10b981', 'price-text' => '#ffffff'],
        'violet' => ['name' => 'Digital Lavender', 'bg' => '#f6f5fb', 'panel' => '#ffffff', 'text' => '#221c35', 'muted' => '#6d6a80', 'line' => '#e7e4f2',
            'accent' => '#7c3aed', 'accent-soft' => '#f3edff', 'hero1' => '#4c1d95', 'hero2' => '#7c3aed', 'price1' => '#6d28d9', 'price2' => '#a78bfa', 'price-text' => '#ffffff'],
        'sunset' => ['name' => 'Sunset Coral', 'bg' => '#fbf6f3', 'panel' => '#ffffff', 'text' => '#2b1d16', 'muted' => '#7a6a62', 'line' => '#f0e3dc',
            'accent' => '#ea580c', 'accent-soft' => '#fff1e8', 'hero1' => '#9a3412', 'hero2' => '#f97316', 'price1' => '#ea580c', 'price2' => '#fb7185', 'price-text' => '#ffffff'],
        'rose' => ['name' => 'Viva Magenta', 'bg' => '#fbf5f7', 'panel' => '#ffffff', 'text' => '#2a1520', 'muted' => '#7b6470', 'line' => '#f1e1e8',
            'accent' => '#be185d', 'accent-soft' => '#fdeef5', 'hero1' => '#831843', 'hero2' => '#db2777', 'price1' => '#be123c', 'price2' => '#ec4899', 'price-text' => '#ffffff'],
        'teal' => ['name' => 'Aqua Mint', 'bg' => '#f2f8f8', 'panel' => '#ffffff', 'text' => '#132a2a', 'muted' => '#5e7474', 'line' => '#dcebea',
            'accent' => '#0d9488', 'accent-soft' => '#e4f7f5', 'hero1' => '#134e4a', 'hero2' => '#0d9488', 'price1' => '#0f766e', 'price2' => '#2dd4bf', 'price-text' => '#ffffff'],
        'mocha' => ['name' => 'Mocha Mousse', 'bg' => '#f7f3ef', 'panel' => '#fffdfb', 'text' => '#2e2119', 'muted' => '#7d6c60', 'line' => '#ebe1d8',
            'accent' => '#8b5e3c', 'accent-soft' => '#f5ece4', 'hero1' => '#4a3224', 'hero2' => '#a47864', 'price1' => '#7a5136', 'price2' => '#b08468', 'price-text' => '#ffffff'],
        'amber' => ['name' => 'Saffron Gold', 'bg' => '#faf7f0', 'panel' => '#ffffff', 'text' => '#2a2212', 'muted' => '#7a7060', 'line' => '#eee5d2',
            'accent' => '#b45309', 'accent-soft' => '#fef6e4', 'hero1' => '#78350f', 'hero2' => '#d97706', 'price1' => '#f59e0b', 'price2' => '#fbbf24', 'price-text' => '#1f1300'],
        'midnight' => ['name' => 'Midnight', 'dark' => true, 'bg' => '#0b1120', 'panel' => '#141c2f', 'text' => '#e2e8f0', 'muted' => '#94a3b8', 'line' => '#26324a',
            'accent' => '#38bdf8', 'accent-soft' => '#10273a', 'hero1' => '#020617', 'hero2' => '#1e293b', 'price1' => '#0369a1', 'price2' => '#0ea5e9', 'price-text' => '#ffffff'],
        'neon' => ['name' => 'Cyber Lime', 'dark' => true, 'bg' => '#0a0a0a', 'panel' => '#161616', 'text' => '#f4f4f5', 'muted' => '#a1a1aa', 'line' => '#2a2a2a',
            'accent' => '#a3e635', 'accent-soft' => '#1c2610', 'hero1' => '#0a0a0a', 'hero2' => '#27272a', 'price1' => '#84cc16', 'price2' => '#bef264', 'price-text' => '#0a0a0a'],
    ];

    public static function locale(): string
    {
        $locale = (string) config('frontol.locale', 'uz');

        return isset(self::LOCALES[$locale]) ? $locale : 'uz';
    }

    public static function themeKey(): string
    {
        $theme = (string) config('frontol.theme', 'ocean');

        return isset(self::THEMES[$theme]) ? $theme : 'ocean';
    }

    /** CSS custom properties for the chosen theme. */
    public static function css(?string $key = null): string
    {
        $t = self::THEMES[$key ?? self::themeKey()];
        $dark = !empty($t['dark']);

        // Shared surfaces that differ between light and dark themes.
        $vars = $t + ($dark ? [
            'input' => '#0f1626', 'soft' => 'rgba(255,255,255,.05)', 'th' => 'rgba(255,255,255,.03)',
            'ok' => '#4ade80', 'ok-bg' => 'rgba(34,197,94,.14)', 'bad' => '#f87171', 'bad-bg' => 'rgba(239,68,68,.15)',
            'warn' => '#fbbf24', 'warn-bg' => 'rgba(245,158,11,.15)', 'danger' => '#f87171', 'on-accent' => '#0a0a0a',
        ] : [
            'input' => '#ffffff', 'soft' => '#f1f5f9', 'th' => '#fafbfc',
            'ok' => '#15803d', 'ok-bg' => '#dcfce7', 'bad' => '#b91c1c', 'bad-bg' => '#fee2e2',
            'warn' => '#b45309', 'warn-bg' => '#fef3c7', 'danger' => '#b91c1c', 'on-accent' => '#ffffff',
        ]);

        $out = [];
        foreach ($vars as $name => $value) {
            if ($name !== 'name' && $name !== 'dark') {
                $out[] = '--' . $name . ':' . $value;
            }
        }

        return ':root{' . implode(';', $out) . ';color-scheme:' . ($dark ? 'dark' : 'light') . '}';
    }
}
