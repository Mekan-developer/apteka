<?php

namespace App\Http\Controllers\Analytics;

use App\Http\Requests\Analytics\DrugDictionaryRequest;
use App\Http\Resources\Analytics\DictionaryEntryResource;
use App\Services\Analytics\DrugDictionaryService;
use App\Support\ArrayPaginator;
use Inertia\Inertia;
use Inertia\Response;

class DrugDictionaryController extends AnalyticsController
{
    /**
     * The dictionary of drugs and the names the price sheets give them.
     */
    public function __invoke(DrugDictionaryRequest $request, DrugDictionaryService $dictionary): Response
    {
        $query = trim((string) $request->validated('q'));
        $entries = $dictionary->search($query);

        return $this->render('analytics/Dictionary', [
            'filters' => ['q' => $query],
            'rows' => DictionaryEntryResource::collection(ArrayPaginator::paginate(
                $entries,
                (int) config('prices.analytics.per_page'),
                $request,
            )),
            'export' => Inertia::optional(fn (): array => DictionaryEntryResource::collection($entries)->resolve()),
        ]);
    }
}
