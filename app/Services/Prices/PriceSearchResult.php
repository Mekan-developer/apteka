<?php

namespace App\Services\Prices;

/**
 * Everything one search found: the positions of the drug over the compared dates and the position opened in detail.
 */
final readonly class PriceSearchResult
{
    /**
     * @param  list<PricePosition>  $positions  Most relevant first, then those sold now by more pharmacies.
     * @param  string|null  $correctedTo  The drug name shown when the query was most likely misspelt.
     * @param  PricePosition|null  $selected  The position opened in detail; its offers carry their pharmacy and sheet discounts.
     */
    public function __construct(
        public array $positions,
        public ?string $correctedTo,
        public ?PricePosition $selected,
    ) {}

    public static function empty(): self
    {
        return new self([], null, null);
    }
}
