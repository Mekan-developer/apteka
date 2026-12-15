<?php

namespace App\Services\Analytics;

/**
 * One drug of a supplier's price list on the last two dates, next to our own prices.
 */
final readonly class AssortmentRow
{
    public function __construct(
        public CatalogueGroup $group,
        public AssortmentChange $change,
        public ?float $supplierBefore,
        public ?float $supplierNow,
        public ?float $ownBefore,
        public ?float $ownNow,
        public bool $ownSellsNow,
    ) {}

    /**
     * The supplier's price minus ours on the last date.
     */
    public function difference(): ?float
    {
        return $this->supplierNow === null || $this->ownNow === null ? null : $this->supplierNow - $this->ownNow;
    }
}
