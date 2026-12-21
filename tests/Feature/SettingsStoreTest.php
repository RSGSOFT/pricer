<?php

namespace Tests\Feature;

use App\Services\Frontol\SettingsStore;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SettingsStoreTest extends TestCase
{
    private $dir;

    protected function setUp(): void
    {
        parent::setUp();
        // Own storage folder, so the real settings are never touched.
        $this->dir = sys_get_temp_dir() . '/frontol-settings-' . uniqid();
        File::makeDirectory($this->dir . '/app', 0755, true);
        $this->app->useStoragePath($this->dir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_nothing_saved_yet()
    {
        $this->assertSame([], SettingsStore::load());
        $this->assertFileDoesNotExist(SettingsStore::path());
    }

    public function test_saves_and_updates_values_with_their_types()
    {
        SettingsStore::save(['port' => 3050, 'currency' => "so'm", 'scale_weight_prefix' => '02', 'other' => 'x']);
        SettingsStore::save(['port' => 3051]);

        $saved = SettingsStore::load();
        ksort($saved);
        $this->assertSame(['currency' => "so'm", 'port' => 3051, 'scale_weight_prefix' => '02'], $saved);
    }

    public function test_first_start_copies_everything_and_sqlite_wins_afterwards()
    {
        config(['frontol.host' => '10.0.0.7']);
        SettingsStore::applyToConfig();

        $saved = SettingsStore::load();
        $this->assertSame('10.0.0.7', $saved['host']);
        $this->assertEmpty(array_diff(SettingsStore::KEYS, array_keys($saved)));

        config(['frontol.host' => 'changed-in-env']);
        SettingsStore::applyToConfig();
        $this->assertSame('10.0.0.7', config('frontol.host'));
    }

    public function test_settings_page_saves_to_sqlite()
    {
        $this->post('/settings', [
            'action' => 'save', 'host' => '127.0.0.1', 'port' => 3050, 'database' => 'D:\bases\MAIN.GDB',
            'username' => 'SYSDBA', 'password' => 'пароль', 'charset' => 'UTF8', 'per_page' => 50,
            'currency' => 'сум', 'price_decimals' => 0, 'clear_after' => 15, 'locale' => 'ru', 'theme' => 'teal',
            'scale_weight_prefix' => '22', 'scale_count_prefix' => '23',
        ])->assertSessionHasNoErrors()->assertRedirect('/settings');

        SettingsStore::applyToConfig();
        $this->assertSame('D:\bases\MAIN.GDB', config('frontol.database'));
        $this->assertSame('пароль', config('frontol.password'));
        $this->assertSame(0, config('frontol.price_decimals'));
        $this->assertSame('22', config('frontol.scale_weight_prefix'));
    }

    public function test_imports_old_json_file_once()
    {
        $json = $this->dir . '/app/frontol-settings.json';
        file_put_contents($json, json_encode(['host' => '10.0.0.5', 'port' => 3050]));

        $this->assertSame(['host' => '10.0.0.5', 'port' => 3050], SettingsStore::load());
        $this->assertFileDoesNotExist($json);
        $this->assertFileExists($json . '.imported');
        $this->assertSame('10.0.0.5', SettingsStore::load()['host']);
    }

    public function test_damaged_file_falls_back_to_env_values()
    {
        file_put_contents(SettingsStore::path(), str_repeat('not a database ', 100));
        $before = config('frontol');

        SettingsStore::applyToConfig();

        $this->assertSame($before, config('frontol'));
    }
}
