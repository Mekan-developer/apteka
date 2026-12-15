<?php

namespace App\Http\Controllers\Analytics;

use App\Http\Requests\Analytics\MarketRequest;
use App\Http\Resources\Analytics\MarketRowResource;
use App\Services\Analytics\MarketAnalyticsService;
use App\Support\ArrayPaginator;
use Inertia\Inertia;
use Inertia\Response;

class MarketController extends AnalyticsController
{
    /**
     * Market signals between two dates: drugs that disappeared, became scarcer, dearer or cheaper.
     */
    public function __invoke(MarketRequest $request, MarketAnalyticsService $market): Response
    {
        $filters = $request->filters();
        $report = $market->analyse($filters);

        return $this->render('analytics/Market', [
            'filters' => [
                'mode' => $filters->mode->value,
                'from' => $report?->fromUploadId,
                'to' => $report?->toUploadId,
                'metric' => $filters->metric,
                'sort' => $filters->sort,
                'min_sources' => $filters->minSources,
                'common' => $filters->commonOnly,
                'paired' => $filters->paired,
                'own' => $filters->own,
                'q' => $filters->query,
            ],
            'counts' => $report->counts ?? [],
            'ownPharmacy' => $this->ownPharmacyName(),
            'rows' => MarketRowResource::collection(ArrayPaginator::paginate(
                $report->rows ?? [],
                (int) config('prices.analytics.market_per_page'),
                $request,
            )),
            'export' => Inertia::optional(fn (): array => MarketRowResource::collection($report->rows ?? [])->resolve()),
        ]);
    }
}
