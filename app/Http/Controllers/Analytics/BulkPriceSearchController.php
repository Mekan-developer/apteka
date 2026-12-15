<?php

namespace App\Http\Controllers\Analytics;

use Inertia\Response;

class BulkPriceSearchController extends AnalyticsController
{
    /**
     * The bulk search page: a list from Excel or pasted lines is priced in parts through the API.
     */
    public function __invoke(): Response
    {
        return $this->render('analytics/Bulk', [
            'maxNamesPerRequest' => (int) config('prices.analytics.bulk_max_names'),
            'ownPharmacy' => $this->ownPharmacyName(),
        ]);
    }
}
