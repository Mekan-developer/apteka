<?php

namespace App\Http\Controllers\Analytics;

use App\Http\Requests\Analytics\SupplierAssortmentRequest;
use App\Http\Resources\Analytics\AssortmentRowResource;
use App\Services\Analytics\SupplierAssortmentService;
use App\Support\ArrayPaginator;
use Inertia\Inertia;
use Inertia\Response;

class SupplierAssortmentController extends AnalyticsController
{
    /**
     * One supplier's price list on the last two dates next to our own prices.
     */
    public function __invoke(SupplierAssortmentRequest $request, SupplierAssortmentService $assortment): Response
    {
        $report = $assortment->compare(
            $request->filled('pharmacy') ? $request->integer('pharmacy') : null,
            trim((string) $request->validated('q')),
            $request->change(),
        );

        return $this->render('analytics/Assortment', [
            'suppliers' => collect($assortment->suppliers())
                ->map(fn (string $name, int $id): array => ['id' => $id, 'name' => $name])
                ->values()
                ->all(),
            'ownPharmacy' => $this->ownPharmacyName(),
            'filters' => [
                'pharmacy' => $report?->pharmacyId,
                'q' => trim((string) $request->validated('q')),
                'change' => $request->change(),
            ],
            'report' => $report === null ? null : [
                'pharmacy_name' => $report->pharmacyName,
                'before_upload_id' => $report->beforeUploadId,
                'now_upload_id' => $report->nowUploadId,
                'comparable' => $report->comparable,
                'counts' => $report->counts,
            ],
            'rows' => AssortmentRowResource::collection(ArrayPaginator::paginate(
                $report->rows ?? [],
                (int) config('prices.analytics.per_page'),
                $request,
            )),
            'export' => Inertia::optional(fn (): array => AssortmentRowResource::collection($report->rows ?? [])->resolve()),
        ]);
    }
}
