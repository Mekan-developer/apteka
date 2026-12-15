<?php

namespace App\Http\Controllers\Analytics;

use App\Http\Requests\Analytics\PresenceTrendRequest;
use App\Http\Resources\Analytics\PresenceTrendRowResource;
use App\Services\Analytics\PresenceTrendRow;
use App\Services\Analytics\PresenceTrendService;
use App\Support\ArrayPaginator;
use Inertia\Inertia;
use Inertia\Response;

class PresenceTrendController extends AnalyticsController
{
    /**
     * How many sources listed every drug on each date: the drugs whose presence changed.
     */
    public function __invoke(PresenceTrendRequest $request, PresenceTrendService $trends): Response
    {
        $report = $trends->trends(
            query: trim((string) $request->validated('q')),
            direction: $request->direction(),
            minSources: max(1, $request->integer('min_sources', 1)),
            commonOnly: $request->commonOnly(),
        );

        return $this->render('analytics/Trends', [
            'filters' => [
                'q' => trim((string) $request->validated('q')),
                'direction' => $request->direction(),
                'min_sources' => max(1, $request->integer('min_sources', 1)),
                'common' => $request->commonOnly(),
            ],
            'summary' => [
                'rows' => count($report->rows),
                'grew' => count(array_filter($report->rows, fn (PresenceTrendRow $row): bool => $row->grew())),
                'shrank' => count(array_filter($report->rows, fn (PresenceTrendRow $row): bool => $row->shrank())),
                'sources' => $report->sourcesCompared,
            ],
            'rows' => PresenceTrendRowResource::collection(ArrayPaginator::paginate(
                $report->rows,
                (int) config('prices.analytics.per_page'),
                $request,
            )),
            'export' => Inertia::optional(fn (): array => PresenceTrendRowResource::collection($report->rows)->resolve()),
        ]);
    }
}
