<?php

namespace App\Services\Analytics;

use App\Models\PriceUploadSheet;
use App\Repositories\PriceUploadSheetRepository;
use App\Services\Prices\PriceDates;
use App\Services\Prices\PriceSearchService;
use Illuminate\Database\Eloquent\Collection;

/**
 * How every price sheet of the compared dates was read: which columns, how many products. The audit tab
 * shows it next to the method, so every number of the analytics can be traced back to a sheet.
 */
class PriceAuditService
{
    public function __construct(
        private readonly PriceSearchService $search,
        private readonly PriceUploadSheetRepository $sheets,
    ) {}

    public function dates(): PriceDates
    {
        return $this->search->dates();
    }

    /**
     * @return Collection<int, PriceUploadSheet> Oldest date first, in workbook order.
     */
    public function sheets(): Collection
    {
        $uploadIds = $this->dates()->uploadIds();
        $order = array_flip($uploadIds);

        return $this->sheets->forUploads($uploadIds)
            ->sortBy(fn (PriceUploadSheet $sheet): array => [$order[$sheet->price_upload_id] ?? PHP_INT_MAX, $sheet->sheet_index])
            ->values();
    }
}
