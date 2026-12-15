<?php

namespace App\Http\Controllers\Analytics;

use App\Http\Resources\Analytics\PriceAuditSheetResource;
use App\Models\PriceUpload;
use App\Services\Analytics\PriceAuditService;
use Inertia\Response;

class PriceAuditController extends AnalyticsController
{
    /**
     * The method behind the analytics and how every price sheet of the compared dates was read.
     */
    public function __invoke(PriceAuditService $audit): Response
    {
        return $this->render('analytics/Audit', [
            'sheets' => PriceAuditSheetResource::collection($audit->sheets())->resolve(),
            'files' => $audit->dates()->uploads
                ->mapWithKeys(fn (PriceUpload $upload): array => [$upload->id => $upload->original_filename])
                ->all(),
            'rows' => $audit->dates()->uploads
                ->mapWithKeys(fn (PriceUpload $upload): array => [$upload->id => $upload->rows_total])
                ->all(),
        ]);
    }
}
