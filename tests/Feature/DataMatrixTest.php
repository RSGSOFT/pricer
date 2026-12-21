<?php

namespace Tests\Feature;

use App\Http\Livewire\PriceChecker;
use App\Services\Frontol\FrontolConnection;
use App\Services\Frontol\PriceRepository;
use App\Support\DataMatrix;
use Livewire\Livewire;
use Tests\TestCase;

class DataMatrixTest extends TestCase
{
    private const WATER = "0104780000000017215abcDEF\"%12\x1d93Zz9+";

    protected function setUp(): void
    {
        parent::setUp();
        config(['frontol.price_decimals' => 2]);
    }

    /** Fake database with one ware stored under $stored; records every binding it receives. */
    private function fakeDb(string $stored): FrontolConnection
    {
        $db = new class($stored) extends FrontolConnection {
            public $seen = [];
            private $stored;

            public function __construct(string $stored)
            {
                $this->stored = $stored;
            }

            public function select(string $sql, array $bindings = []): array
            {
                $this->seen = array_merge($this->seen, $bindings);
                if (substr_count($sql, '?') !== count($bindings)) {
                    throw new \RuntimeException('Placeholders and bindings differ');
                }
                if (strpos($sql, 'b.WAREID, b.ASPECTVALUE1ID') !== false) {
                    return $bindings === [$this->stored] ? [['wareid' => 7, 'factor' => 1]] : [];
                }
                if (strpos($sql, 'WHERE s.ID = ?') !== false) {
                    return [['id' => 7, 'code' => 900, 'mark' => '', 'name' => 'Water 1.5L', 'flags' => 0,
                        'group_name' => null, 'minprice' => 0, 'price' => 5000, 'stock' => 3]];
                }

                return [];
            }
        };
        $this->app->instance(FrontolConnection::class, $db);

        return $db;
    }

    public function test_takes_13_digits_after_the_3_character_sign()
    {
        $this->assertSame(['4780000000017'], DataMatrix::gtins(self::WATER));
        $this->assertSame(['4780000000017'], DataMatrix::gtins("\x1d" . self::WATER));
        $this->assertSame(['4780000000017'], DataMatrix::gtins(']d2' . self::WATER));
    }

    public function test_cigarette_pack_and_ean8()
    {
        $this->assertSame(['4780000000014'], DataMatrix::gtins('04780000000014aBcDeFgAAAAxxxx'));
        $this->assertSame([], DataMatrix::gtins('04780000000017aBcDeFgAAAAxxxx')); // wrong check digit
        $this->assertSame(['0000096385074', '96385074'], DataMatrix::gtins('010000009638507421abcdef'));
    }

    public function test_other_text_is_not_datamatrix()
    {
        foreach (['', '96385074', '4780000000017', 'Mineral water 1.5 litre still'] as $text) {
            $this->assertSame([], DataMatrix::gtins($text), $text);
        }
    }

    public function test_checker_finds_item_and_never_queries_the_long_code()
    {
        $db = $this->fakeDb('4780000000017');

        Livewire::test(PriceChecker::class)
            ->call('search', self::WATER)
            ->assertSee('Water 1.5L')
            ->assertSee('5 000.00');

        $this->assertNotContains(self::WATER, $db->seen);
    }

    public function test_price_list_filters_by_gtin_only()
    {
        $db = $this->fakeDb('4780000000017');

        app(PriceRepository::class)->paginate(self::WATER, null, 1, 50);

        $this->assertSame(['4780000000017'], array_values(array_unique($db->seen)));
    }

    public function test_long_plain_barcode_in_database_still_wins()
    {
        $this->fakeDb('04780000000017');

        $item = app(PriceRepository::class)->findByBarcode('04780000000017');
        $this->assertSame('04780000000017', $item['scanned_barcode']);
    }
}
