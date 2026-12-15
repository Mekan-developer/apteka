<?php

namespace App\Http\Controllers\Analytics;

use App\Actions\Pharmacies\ListKeyPharmacyNamesAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\PriceDatesResource;
use App\Services\Analytics\PriceCatalogueService;
use App\Services\Prices\PriceSearchService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The tabs of the price analytics share their header — the compared dates and the totals over them —
 * and the key pharmacies every tab marks with a star.
 */
abstract class AnalyticsController extends Controller
{
    public function __construct(protected readonly PriceSearchService $search, private readonly ListKeyPharmacyNamesAction $keyPharmacyNames) {}

    /**
     * @param  array<string, mixed>  $props
     */
    protected function render(string $component, array $props): Response
    {
        return Inertia::render($component, [
            'overview' => (new PriceDatesResource($this->search->dates()))->resolve(),
            'pricesStale' => $this->search->pricesAreStale(),
            'keyPharmacies' => $this->keyPharmacyNames->handle(),
            ...$props,
        ]);
    }

    /**
     * Our own price list as the tabs name it, e.g. «HayyrlyDerman»; null when it is not among the sources.
     */
    protected function ownPharmacyName(): ?string
    {
        $catalogue = app(PriceCatalogueService::class)->catalogue();

        return $catalogue->ownPharmacyId === null ? null : $catalogue->pharmacyName($catalogue->ownPharmacyId);
    }
}
