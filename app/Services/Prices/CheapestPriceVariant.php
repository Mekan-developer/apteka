<?php

namespace App\Services\Prices;

use App\Models\PriceItem;
use Illuminate\Database\Eloquent\Collection;

/**
 * The cheapest pharmacies for one variant of a drug («Азитромицин · 500 мг · таблетки · №3»).
 */
final readonly class CheapestPriceVariant
{
    /**
     * @param  Collection<int, PriceItem>  $offers  Cheapest first, one per pharmacy; each carries its "place" and
     *                                              "price_difference" (how much dearer than the first place).
     * @param  int  $pharmaciesCount  How many pharmacies sell the variant, also beyond the shown offers.
     */
    public function __construct(
        public PricePosition $position,
        public Collection $offers,
        public int $pharmaciesCount,
    ) {}

    /**
     * E.g. "12.50".
     */
    public function lowestPrice(): ?string
    {
        return $this->offers->first()?->effective_price;
    }
}
