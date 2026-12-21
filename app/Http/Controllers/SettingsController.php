<?php

namespace App\Http\Controllers;

use App\Services\Frontol\BarcodeTemplates;
use App\Services\Frontol\FrontolConnection;
use App\Services\Frontol\SettingsStore;
use App\Support\Appearance;
use Illuminate\Http\Request;
use Throwable;

/**
 * /settings — Frontol DB connection and display options. No login, as requested:
 * keep the site on the local network only.
 */
class SettingsController extends Controller
{
    public function edit()
    {
        return view('settings', [
            'settings' => config('frontol'),
            'ready' => SettingsStore::ready(),
        ]);
    }

    public function update(Request $request)
    {
        $values = $this->validated($request);

        if ($request->input('action') !== 'test' && !SettingsStore::ready()) {
            // The page itself shows the same message.
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => __('ui.migrate_needed')])
                : back()->withInput($request->except('password'));
        }

        if ($request->input('action') === 'prefixes') {
            return response()->json($this->readPrefixes($values));
        }

        if ($request->input('action') === 'test') {
            if ($request->expectsJson()) {
                return response()->json($this->testConnection($values));
            }

            $request->flashExcept('password');

            return back()->with('test', $this->testConnection($values));
        }

        SettingsStore::save($values);

        return redirect()->route('settings.edit')->with('saved', true);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'host' => 'required|string|max:255',
            'port' => 'required|integer|min:1|max:65535',
            'database' => 'required|string|max:500',
            'username' => 'required|string|max:100',
            'password' => 'nullable|string|max:100',
            'charset' => 'required|in:UTF8,WIN1251',
            'per_page' => 'required|integer|min:10|max:500',
            'currency' => 'nullable|string|max:20',
            'price_decimals' => 'required|integer|min:0|max:4',
            'clear_after' => 'required|integer|min:0|max:600',
            'show_qty' => 'nullable|boolean',
            'show_min_price' => 'nullable|boolean',
            'scale_prefixes' => 'nullable|array|max:100',
            'scale_prefixes.*.prefix' => 'nullable|digits:2|distinct',
            'scale_prefixes.*.name' => 'nullable|string|max:100',
            'locale' => 'required|in:' . implode(',', array_keys(Appearance::LOCALES)),
            'theme' => 'required|in:' . implode(',', array_keys(Appearance::THEMES)),
        ], [
            'required' => __('ui.v_required'),
            'integer' => __('ui.v_integer'),
            'min' => __('ui.v_min'),
            'max' => __('ui.v_max'),
            'in' => __('ui.v_in'),
            'digits' => __('ui.v_digits'),
            'distinct' => __('ui.v_distinct'),
        ], [
            'host' => __('ui.host'),
            'port' => __('ui.port'),
            'database' => __('ui.db_path'),
            'username' => __('ui.username'),
            'password' => __('ui.password'),
            'charset' => __('ui.charset'),
            'per_page' => __('ui.per_page'),
            'currency' => __('ui.currency'),
            'price_decimals' => __('ui.price_decimals'),
            'clear_after' => __('ui.clear_after'),
            'show_qty' => __('ui.show_qty'),
            'show_min_price' => __('ui.show_min_price'),
            'scale_prefixes' => __('ui.scale_section'),
            'scale_prefixes.*.prefix' => __('ui.scale_prefix'),
            'scale_prefixes.*.name' => __('ui.name'),
            'locale' => __('ui.language'),
            'theme' => __('ui.theme'),
        ]);

        // Empty password field = keep the current one.
        if (($data['password'] ?? '') === '' && !$request->boolean('clear_password')) {
            $data['password'] = config('frontol.password');
        }
        $data['password'] = (string) ($data['password'] ?? '');
        $data['currency'] = (string) ($data['currency'] ?? '');

        // Rows without a prefix are dropped.
        $prefixes = [];
        foreach ($data['scale_prefixes'] ?? [] as $row) {
            if (($row['prefix'] ?? '') !== '') {
                $prefixes[] = ['prefix' => (string) $row['prefix'], 'name' => (string) ($row['name'] ?? '')];
            }
        }
        $data['scale_prefixes'] = $prefixes;

        $data['port'] = (int) $data['port'];
        $data['per_page'] = (int) $data['per_page'];
        $data['price_decimals'] = (int) $data['price_decimals'];
        $data['clear_after'] = (int) $data['clear_after'];
        $data['show_qty'] = $request->boolean('show_qty');
        $data['show_min_price'] = $request->boolean('show_min_price');

        return $data;
    }

    /**
     * Replace the stored prefixes with those of Frontol's barcode templates.
     * If the database cannot be read or has none, the stored ones stay.
     */
    private function readPrefixes(array $values): array
    {
        try {
            $found = BarcodeTemplates::prefixes(app()->make('frontol.connect', ['config' => $values]));
            if ($found['prefixes']) {
                SettingsStore::save(['scale_prefixes' => $found['prefixes']]);
            }
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        $count = count($found['prefixes']);
        $message = $count ? __('ui.prefixes_found', ['count' => $count]) : __('ui.prefixes_none');
        if ($found['skipped']) {
            $message .= ' ' . __('ui.prefixes_skipped', ['names' => implode(', ', $found['skipped'])]);
        }

        return ['ok' => $count > 0, 'message' => $message, 'prefixes' => $found['prefixes']];
    }

    private function testConnection(array $values): array
    {
        try {
            $db = new FrontolConnection($values);
            $row = $db->selectOne('SELECT COUNT(*) AS CNT FROM SPRT WHERE ISWARE = 1 AND COALESCE(DELETED, 0) = 0');

            return ['ok' => true, 'message' => __('ui.test_ok', ['count' => number_format((int) $row['cnt'], 0, '.', ' ')])];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}
