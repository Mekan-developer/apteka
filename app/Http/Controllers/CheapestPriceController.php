<?php

namespace App\Http\Controllers;

use App\Actions\Pharmacies\ListKeyPharmacyNamesAction;
use App\Http\Requests\Prices\SearchPricesRequest;
use App\Http\Resources\CheapestPricesResource;
use App\Services\Prices\CheapestPrices;
use App\Services\Prices\PriceSearchService;
use Inertia\Inertia;
use Inertia\Response;

class CheapestPriceController extends Controller
{
    /**
     * Where a drug is cheapest now: the cheapest pharmacies for each of its variants.
     */
    public function __invoke(SearchPricesRequest $request, PriceSearchService $search, ListKeyPharmacyNamesAction $keyPharmacyNames): Response
    {
        $query = $request->searchQuery();
        $result = $query === '' ? CheapestPrices::empty() : $search->cheapest($query);

        return Inertia::render('cheapest-prices/Index', [
            'query' => $query,
            'minQueryLength' => (int) config('prices.search.min_query_length'),
            'pricesDate' => $search->activeUpload()?->activated_at?->toIso8601String(),
            'pricesStale' => $search->pricesAreStale(),
            'pharmaciesCount' => $search->pharmaciesCount(),
            'popularQueries' => config('prices.search.popular'),
            'keyPharmacies' => $keyPharmacyNames->handle(),
            'result' => (new CheapestPricesResource($result))->resolve(),
            'suggestions' => $query !== '' && $result->variants === [] ? $search->suggestions($query) : [],
        ]);
    }
}
