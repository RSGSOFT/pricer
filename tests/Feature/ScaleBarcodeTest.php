<?php

namespace Tests\Feature;

use App\Http\Livewire\PriceChecker;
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
        config(['frontol.scale_weight_prefix' => '22', 'frontol.scale_count_prefix' => '23']);
    }

    /** Fake database holding one ware (id 7, price 20000) with the given barcode. */
    private function fakeDb(string $stored): void
    {
        $this->app->instance(FrontolConnection::class, new class($stored) extends FrontolConnection {
            private $stored;

            public function __construct(string $stored)
            {
                $this->stored = $stored;
            }

            public function select(string $sql, array $bindings = []): array
            {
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

        config(['frontol.scale_weight_prefix' => '', 'frontol.scale_count_prefix' => '']);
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
            ->set('q', '2200123005254')
            ->call('search')
            ->assertSee('Cheese')
            ->assertSee('20 000.00')
            ->assertDontSee('0.525')
            ->assertDontSee('10 500.00');
    }

    public function test_settings_show_and_validate_prefixes()
    {
        // Invalid input only: a valid post would overwrite the real settings file.
        $this->get('/settings')->assertOk()->assertSee('name="scale_weight_prefix"', false)->assertSee('value="22"', false);

        $this->post('/settings', ['scale_weight_prefix' => '2', 'scale_count_prefix' => '2x'])
            ->assertSessionHasErrors(['scale_weight_prefix', 'scale_count_prefix']);
        $this->post('/settings', ['scale_weight_prefix' => '22', 'scale_count_prefix' => '22'])
            ->assertSessionHasErrors('scale_count_prefix');
        $this->post('/settings', ['scale_weight_prefix' => '', 'scale_count_prefix' => ''])
            ->assertSessionDoesntHaveErrors(['scale_weight_prefix', 'scale_count_prefix']);
    }
}
