<?php

namespace App\Http\Livewire;

use App\Services\Frontol\PriceRepository;
use Livewire\Component;
use Throwable;

/**
 * Retail price checker. A scan or search updates the result without reloading
 * the page; the screen clears itself after config('frontol.clear_after') seconds.
 */
class PriceChecker extends Component
{
    /** Last search: GTIN/barcode, name, code, article or price. The input field itself is emptied. */
    public $q = '';

    /** Ware chosen from the result list. */
    public $ware = 0;

    /** Keeps ?q=…&id=… in the address bar, so links from other pages still work. */
    protected $queryString = [
        'q' => ['except' => ''],
        'ware' => ['except' => 0, 'as' => 'id'],
    ];

    /** Direct link by barcode: /?gtin=4780000000017 opens that item. */
    public function mount()
    {
        $gtin = trim((string) request()->query('gtin', ''));
        if ($gtin !== '') {
            $this->q = $gtin;
            $this->ware = 0;
        }
    }

    public function search($text)
    {
        $this->q = trim((string) $text);
        $this->ware = 0;
    }

    public function select($id)
    {
        $this->ware = (int) $id;
    }

    public function clear()
    {
        $this->q = '';
        $this->ware = 0;
    }

    public function render()
    {
        $q = trim((string) $this->q);
        $id = (int) $this->ware;
        $results = [];
        $item = null;
        $error = null;

        try {
            $prices = app(PriceRepository::class);

            if ($id) {
                $item = $prices->find($id);
            } elseif ($q !== '') {
                // A scanned barcode opens its item at once (with the scanned variant's price).
                $item = $prices->findByBarcode($q);
            }

            // The search goes through all items, so it is skipped when a barcode matched.
            if ($q !== '' && ($id || !$item)) {
                $results = $prices->search($q);
                $item = $item ?? $prices->findByCode($q);
                if (!$item && count($results) === 1) {
                    $item = $prices->find((int) $results[0]['id']);
                }
            }
        } catch (Throwable $e) {
            report($e);
            $error = $e->getMessage();
        }

        return view('livewire.price-checker', [
            'q' => $q,
            'results' => $results,
            'item' => $item,
            'error' => $error,
            'showQty' => (bool) config('frontol.show_qty'),
            'showMinPrice' => (bool) config('frontol.show_min_price'),
            'clearAfter' => (int) config('frontol.clear_after', 15),
        ]);
    }
}
