<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Analytics\AnalyticsController;
use App\Http\Requests\Prices\SearchPricesRequest;
use App\Http\Resources\PricePositionDetailResource;
use App\Http\Resources\PriceSearchResultResource;
use App\Services\Prices\PriceSearchResult;
use Inertia\Response;

class SearchController extends AnalyticsController
{
    /**
     * The public search: a drug's positions with their pharmacies and prices on every compared date, without signing in.
     */
    public function __invoke(SearchPricesRequest $request): Response
    {
        $search = $this->search;
        $query = $request->searchQuery();
        $result = $query === '' ? PriceSearchResult::empty() : $search->search($query, $request->positionKey());
        $dates = $search->dates();

        return $this->render('Search', [
            'query' => $query,
            'minQueryLength' => (int) config('prices.search.min_query_length'),
            'pricesDate' => $search->activeUpload()?->activated_at?->toIso8601String(),
            'popularQueries' => config('prices.search.popular'),
            'result' => (new PriceSearchResultResource($result))->resolve(),
            'position' => $result->selected === null
                ? null
                : (new PricePositionDetailResource($result->selected, $dates))->resolve(),
            'suggestions' => $query !== '' && $result->positions === [] ? $search->suggestions($query) : [],
        ]);
    }
}
