<?php

namespace Tests\Feature;

use App\Http\Livewire\PriceChecker;
use App\Services\Frontol\BarcodeTemplates;
use App\Services\Frontol\FrontolConnection;
use App\Services\Frontol\PriceRepository;
use App\Support\ScaleBarcode;
use Livewire\Livewire;
use Tests\TestCase;

class ScaleBarcodeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['frontol.scale_prefixes' => [['prefix' => '22', 'name' => 'Weight'], ['prefix' => '23', 'name' => '']], 'frontol.price_decimals' => 2]);
    }

    /** Fake database holding one ware (id 7, price 20000) with the given barcode. */
    private function fakeDb(string $stored): void
    {
        $this->app->instance(FrontolConnection::class, new class($stored) extends FrontolConnection {
            public $onSelect;
            private $stored;

            public function __construct(string $stored)
            {
                $this->stored = $stored;
            }

            public function select(string $sql, array $bindings = []): array
            {
                if ($this->onSelect) {
                    ($this->onSelect)($sql);
                }
                if (strpos($sql, 'b.WAREID, b.ASPECTVALUE1ID') !== false) {
                    return $bindings === [$this->stored] ? [['wareid' => 7, 'factor' => 1]] : [];
                }
                if (strpos($sql, 'WHERE s.ID = ?') !== false) {
                    return [['id' => 7, 'code' => 900, 'mark' => '', 'name' => 'Cheese', 'flags' => 1,
                        'group_name' => null, 'minprice' => 0, 'price' => 20000, 'stock' => 3]];
                }
                if (strpos($sql, 'SELECT b.WAREID, b.BARCODE') !== false) {
                    return [['wareid' => 7, 'barcode' => $this->stored]];
                }

                return [];
            }
        });
    }

    public function test_reads_gtin_from_weight_and_count_labels()
    {
        $this->assertSame('00123', ScaleBarcode::gtin('2200123005254'));
        $this->assertSame('12345', ScaleBarcode::gtin('2312345000060'));
    }

    public function test_ignores_other_barcodes()
    {
        foreach (['4780000000017', '22001230052', '22001230052541', '22abc23005254', '22', ''] as $barcode) {
            $this->assertNull(ScaleBarcode::gtin($barcode), $barcode);
        }

        config(['frontol.scale_prefixes' => []]);
        $this->assertNull(ScaleBarcode::gtin('2200123005254'));
    }

    public function test_label_finds_item_by_five_digit_gtin()
    {
        $this->fakeDb('00123');

        $item = app(PriceRepository::class)->findByBarcode('2200123005254');

        $this->assertSame(7, $item['id']);
        $this->assertSame('00123', $item['scanned_barcode']);
        $this->assertNull(app(PriceRepository::class)->findByBarcode('2200124005254'));
    }

    public function test_full_barcode_in_database_wins()
    {
        $this->fakeDb('2200123005254');

        $this->assertSame('2200123005254', app(PriceRepository::class)->findByBarcode('2200123005254')['scanned_barcode']);
    }

    public function test_checker_shows_unit_price_not_label_total()
    {
        $this->fakeDb('00123');

        Livewire::test(PriceChecker::class)
            ->call('search', '2200123005254')
            ->assertSee('Cheese')
            ->assertSee('20 000.00')
            ->assertDontSee('0.525')
            ->assertDontSee('10 500.00');
    }

    public function test_stock_is_queried_and_shown_only_when_switched_on()
    {
        foreach ([true, false] as $on) {
            config(['frontol.show_qty' => $on]);
            $this->fakeDb('00123');
            $sql = '';
            $spy = app(FrontolConnection::class);
            $spy->onSelect = function ($query) use (&$sql) {
                $sql .= $query;
            };

            $page = Livewire::test(PriceChecker::class)->call('search', '2200123005254')->assertSee('Cheese');

            $on ? $page->assertSeeHtml('tile stock') : $page->assertDontSeeHtml('tile stock');
            $this->assertSame($on, strpos($sql, 'REMAIND') !== false);
        }
    }

    public function test_barcode_match_skips_the_slow_search()
    {
        foreach (['2200123005254' => false, '4780000000017' => true] as $scan => $searches) {
            $this->fakeDb('00123');
            $sql = '';
            app(FrontolConnection::class)->onSelect = function ($query) use (&$sql) {
                $sql .= $query;
            };

            Livewire::test(PriceChecker::class)->call('search', (string) $scan);

            $this->assertSame($searches, strpos($sql, 's.NAME CONTAINING') !== false);
            // 13 digits are never compared with prices.
            $this->assertStringNotContainsString('DOUBLE PRECISION', $sql);
        }
    }

    public function test_minimum_price_is_off_by_default_and_optional()
    {
        $this->assertFalse((require config_path('frontol.php'))['show_min_price']);

        foreach ([true, false] as $on) {
            config(['frontol.show_min_price' => $on]);
            $this->fakeDb('00123');
            $sql = '';
            app(FrontolConnection::class)->onSelect = function ($query) use (&$sql) {
                $sql .= $query;
            };

            $page = Livewire::test(PriceChecker::class)->call('search', '2200123005254')->assertSee('Cheese');

            $on ? $page->assertSee(__('ui.min_price')) : $page->assertDontSee(__('ui.min_price'));
            $this->assertSame($on, strpos($sql, 'MINPRICE') !== false);
        }
    }

    public function test_settings_show_and_validate_prefixes()
    {
        // Invalid input only: a valid post would overwrite the real settings file.
        $this->get('/settings')->assertOk()->assertSee('name="scale_prefixes[1][prefix]"', false)->assertSee('value="22"', false);

        $this->post('/settings', ['scale_prefixes' => [['prefix' => '2'], ['prefix' => '2x']]])
            ->assertSessionHasErrors(['scale_prefixes.0.prefix', 'scale_prefixes.1.prefix']);
        $this->post('/settings', ['scale_prefixes' => [['prefix' => '22'], ['prefix' => '22']]])
            ->assertSessionHasErrors('scale_prefixes.1.prefix');
        $this->post('/settings', ['scale_prefixes' => [['prefix' => ''], ['prefix' => '']]])
            ->assertSessionDoesntHaveErrors(['scale_prefixes.0.prefix', 'scale_prefixes.1.prefix']);
    }

    public function test_reads_prefixes_from_frontol_templates()
    {
        $db = new class([]) extends FrontolConnection {
            public function select(string $sql, array $bindings = []): array
            {
                return [
                    ['name' => 'Pieces', 'prefixbeg' => '25', 'prefixend' => '', 'length' => 13, 'deleted' => 0],
                    ['name' => 'Weight', 'prefixbeg' => '20', 'prefixend' => '22', 'length' => 13, 'deleted' => null],
                    ['name' => 'Old', 'prefixbeg' => '29', 'prefixend' => '29', 'length' => 13, 'deleted' => 1],
                    ['name' => 'Long', 'prefixbeg' => '777', 'prefixend' => '777', 'length' => 18, 'deleted' => 0],
                ];
            }
        };

        $found = BarcodeTemplates::prefixes($db);

        $this->assertSame(['20', '21', '22', '25'], array_column($found['prefixes'], 'prefix'));
        $this->assertSame(['Weight', 'Weight', 'Weight', 'Pieces'], array_column($found['prefixes'], 'name'));
        $this->assertSame(['Long (777)'], $found['skipped']);
    }
}
