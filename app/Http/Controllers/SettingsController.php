<?php

namespace App\Http\Controllers;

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
            'savedFile' => is_file(SettingsStore::path()),
        ]);
    }

    public function update(Request $request)
    {
        $values = $this->validated($request);

        if ($request->input('action') === 'test') {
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
            'scale_weight_prefix' => 'nullable|digits:2',
            'scale_count_prefix' => 'nullable|digits:2|different:scale_weight_prefix',
            'locale' => 'required|in:' . implode(',', array_keys(Appearance::LOCALES)),
            'theme' => 'required|in:' . implode(',', array_keys(Appearance::THEMES)),
        ], [
            'required' => __('ui.v_required'),
            'integer' => __('ui.v_integer'),
            'min' => __('ui.v_min'),
            'max' => __('ui.v_max'),
            'in' => __('ui.v_in'),
            'digits' => __('ui.v_digits'),
            'different' => __('ui.v_different'),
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
            'scale_weight_prefix' => __('ui.scale_weight_prefix'),
            'scale_count_prefix' => __('ui.scale_count_prefix'),
            'locale' => __('ui.language'),
            'theme' => __('ui.theme'),
        ]);

        // Empty password field = keep the current one.
        if (($data['password'] ?? '') === '' && !$request->boolean('clear_password')) {
            $data['password'] = config('frontol.password');
        }
        $data['password'] = (string) ($data['password'] ?? '');
        $data['currency'] = (string) ($data['currency'] ?? '');
        $data['scale_weight_prefix'] = (string) ($data['scale_weight_prefix'] ?? '');
        $data['scale_count_prefix'] = (string) ($data['scale_count_prefix'] ?? '');
        $data['port'] = (int) $data['port'];
        $data['per_page'] = (int) $data['per_page'];
        $data['price_decimals'] = (int) $data['price_decimals'];
        $data['clear_after'] = (int) $data['clear_after'];

        return $data;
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
