<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Analytics\BulkPriceMatchesRequest;
use App\Http\Resources\Api\V1\BulkPriceMatchResource;
use App\Services\Analytics\BulkPriceMatch;
use App\Services\Analytics\BulkPriceSearchService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BulkPriceMatchController extends Controller
{
    /**
     * The lowest prices on the last date for a part of a bulk list, in the order of the lines.
     */
    public function __invoke(BulkPriceMatchesRequest $request, BulkPriceSearchService $bulk): AnonymousResourceCollection
    {
        $matches = $bulk->match($request->lines(), $request->boolean('include_own'));
        $found = count(array_filter($matches, fn (BulkPriceMatch $match): bool => $match->status === 'found'));

        return BulkPriceMatchResource::collection($matches)->additional([
            'message' => __('messages.bulk_prices_found', ['found' => $found, 'total' => count($matches)]),
        ]);
    }
}
