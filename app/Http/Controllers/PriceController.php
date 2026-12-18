<?php

namespace App\Http\Controllers;

use App\Services\Frontol\PriceRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Throwable;

class PriceController extends Controller
{
    /** @var PriceRepository */
    private $prices;

    public function __construct(PriceRepository $prices)
    {
        $this->prices = $prices;
    }

    /**
     * Home: retail price checker. The page is a Livewire component
     * (App\Http\Livewire\PriceChecker), so scans update without a reload.
     * Accepts ?q=…, ?id=… and ?gtin=… for direct links.
     */
    public function home()
    {
        return view('home');
    }

    /** Full price list with paging (secondary page). */
    public function index(Request $request)
    {
        $search = $request->query('q');
        $groupId = $request->query('group') ? (int) $request->query('group') : null;
        $perPage = (int) config('frontol.per_page');
        $page = max(1, (int) $request->query('page', 1));

        try {
            $result = $this->prices->paginate($search, $groupId, $page, $perPage);
            $groups = $this->prices->groups();
        } catch (Throwable $e) {
            return $this->dbError($e);
        }

        $paginator = new LengthAwarePaginator(
            $result['items'],
            $result['total'],
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('prices.index', [
            'wares' => $paginator,
            'groups' => $groups,
            'search' => $search,
            'groupId' => $groupId,
        ]);
    }

    private function dbError(Throwable $e)
    {
        report($e);

        return response()->view('prices.db-error', ['message' => $e->getMessage()], 500);
    }
}
