<?php

namespace App\Services\Analytics;

use App\Models\PriceItem;

/**
 * The lowest price found for one line of a bulk list, or why there is none.
 */
final readonly class BulkPriceMatch
{
    /**
     * @param  'found'|'review'|'missing'  $status  Review: several drugs fit and the visitor must choose.
     * @param  'dictionary'|'manual'|'no_price'|'choose'|'not_found'  $reason
     * @param  PriceItem|null  $best  The cheapest offer on the last date, with its pharmacy.
     * @param  list<array{group: CatalogueGroup, lowest_price: float|null}>  $candidates  The drugs the line may mean.
     */
    public function __construct(
        public string $name,
        public string $status,
        public string $reason,
        public ?CatalogueGroup $group,
        public ?PriceItem $best,
        public ?float $ownPrice,
        public int $sourcesWithPrice,
        public array $candidates,
    ) {}
}
