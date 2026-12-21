<?php

namespace Tests\Feature;

use App\Services\Frontol\FrontolConnection;
use App\Services\Frontol\SettingsStore;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SettingsStoreTest extends TestCase
{
    private $dir;

    protected function setUp(): void
    {
        parent::setUp();
        // In-memory database (phpunit.xml) and own storage folder: real settings are never touched.
        $this->dir = sys_get_temp_dir() . '/frontol-settings-' . uniqid();
        File::makeDirectory($this->dir . '/app', 0755, true);
        $this->app->useStoragePath($this->dir);
        $this->artisan('migrate')->run();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_nothing_saved_yet()
    {
        $this->assertSame(['scale_prefixes' => []], SettingsStore::load());
    }

    public function test_saves_and_updates_values_with_their_types()
    {
        SettingsStore::save(['port' => 3050, 'currency' => "so'm", 'scale_prefixes' => [['prefix' => '02', 'name' => 'A']], 'other' => 'x']);
        SettingsStore::save(['port' => 3051]);

        $saved = SettingsStore::load();
        ksort($saved);
        $this->assertSame(['currency' => "so'm", 'port' => 3051, 'scale_prefixes' => [['prefix' => '02', 'name' => 'A']]], $saved);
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

    public function test_settings_page_saves_records_to_the_database()
    {
        $this->post('/settings', [
            'action' => 'save', 'host' => '127.0.0.1', 'port' => 3050, 'database' => 'D:\bases\MAIN.GDB',
            'username' => 'SYSDBA', 'password' => 'пароль', 'charset' => 'UTF8', 'per_page' => 50,
            'currency' => 'сум', 'price_decimals' => 0, 'clear_after' => 15, 'show_qty' => '0', 'show_min_price' => '1', 'locale' => 'ru', 'theme' => 'teal',
            'scale_prefixes' => [['prefix' => '22', 'name' => 'Вес'], ['prefix' => '', 'name' => ''], ['prefix' => '25', 'name' => null]],
        ])->assertSessionHasNoErrors()->assertRedirect('/settings');

        SettingsStore::applyToConfig();
        $this->assertSame('D:\bases\MAIN.GDB', config('frontol.database'));
        $this->assertSame('пароль', config('frontol.password'));
        $this->assertSame(0, config('frontol.price_decimals'));
        $this->assertFalse(config('frontol.show_qty'));
        $this->assertTrue(config('frontol.show_min_price'));
        $this->assertSame([['prefix' => '22', 'name' => 'Вес'], ['prefix' => '25', 'name' => '']], config('frontol.scale_prefixes'));
        $this->assertDatabaseHas('settings', ['name' => 'locale', 'value' => '"ru"']);
        $this->assertDatabaseHas('scale_prefixes', ['prefix' => '22', 'name' => 'Вес']);
    }

    public function test_each_import_clears_and_rewrites_the_stored_prefixes()
    {
        SettingsStore::save(['scale_prefixes' => [['prefix' => '29', 'name' => 'Manual']]]);
        $rows = [['name' => 'Weight', 'prefixbeg' => '20', 'prefixend' => '21', 'length' => 13, 'deleted' => 0]];
        $this->app->bind('frontol.connect', function () use (&$rows) {
            return new class($rows) extends FrontolConnection {
                private $rows;

                public function __construct(array $rows)
                {
                    $this->rows = $rows;
                }

                public function select(string $sql, array $bindings = []): array
                {
                    return $this->rows;
                }
            };
        });
        $form = ['action' => 'prefixes', 'host' => 'h', 'port' => 3050, 'database' => 'd', 'username' => 'u',
            'charset' => 'UTF8', 'per_page' => 50, 'price_decimals' => 0, 'clear_after' => 15, 'locale' => 'ru', 'theme' => 'teal'];

        foreach ([1, 2] as $click) {
            $this->postJson('/settings', $form)->assertOk()->assertJson(['ok' => true]);
            $this->assertSame(['20', '21'], array_column(SettingsStore::load()['scale_prefixes'], 'prefix'));
        }

        $rows = [];
        $this->postJson('/settings', $form)->assertJson(['ok' => false]);
        $this->assertCount(2, SettingsStore::load()['scale_prefixes']);
        $this->assertArrayNotHasKey('host', SettingsStore::load());
    }

    public function test_removed_prefixes_stay_removed()
    {
        SettingsStore::save(['scale_prefixes' => [['prefix' => '22', 'name' => '']]]);
        SettingsStore::save(['scale_prefixes' => []]);

        $this->assertSame([], SettingsStore::load()['scale_prefixes']);
    }

    public function test_migration_imports_old_sqlite_file()
    {
        $file = $this->dir . '/app/settings.sqlite';
        $old = new \PDO('sqlite:' . $file);
        $old->exec('CREATE TABLE settings (name TEXT PRIMARY KEY, value TEXT NOT NULL)');
        $old->exec("INSERT INTO settings VALUES ('port', '3051'), ('scale_weight_prefix', '\"22\"'), ('scale_count_prefix', '\"23\"')");
        $old = null;

        $this->artisan('migrate:fresh')->run();

        $saved = SettingsStore::load();
        $this->assertSame(3051, $saved['port']);
        $this->assertSame(['22', '23'], array_column($saved['scale_prefixes'], 'prefix'));
        $this->assertFileDoesNotExist($file);
        $this->assertFileExists($file . '.imported');
    }

    public function test_migration_imports_old_json_file()
    {
        file_put_contents($this->dir . '/app/frontol-settings.json', json_encode(['host' => '10.0.0.5', 'port' => 3050]));

        $this->artisan('migrate:fresh')->run();

        $this->assertSame('10.0.0.5', SettingsStore::load()['host']);
        $this->assertFileExists($this->dir . '/app/frontol-settings.json.imported');
    }

    public function test_without_tables_the_site_opens_and_asks_to_migrate()
    {
        $this->artisan('migrate:rollback')->run();
        $before = config('frontol');

        SettingsStore::applyToConfig();

        $this->assertSame($before, config('frontol'));
        $this->get('/settings')->assertOk()->assertSee('php artisan migrate');
    }
}
