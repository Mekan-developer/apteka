<?php

namespace App\Services\Prices;

/**
 * Where a searched drug is cheapest now: its variants with their cheapest pharmacies.
 */
final readonly class CheapestPrices
{
    /**
     * @param  list<CheapestPriceVariant>  $variants  Most relevant first, then those sold by more pharmacies.
     * @param  int  $pharmaciesCount  Pharmacies selling any of the variants.
     * @param  string|null  $correctedTo  The drug name shown when the query was most likely misspelt.
     */
    public function __construct(
        public array $variants,
        public int $pharmaciesCount,
        public ?string $correctedTo,
    ) {}

    public static function empty(): self
    {
        return new self([], 0, null);
    }

    /**
     * The lowest price over all variants, e.g. "1.10".
     */
    public function lowestPrice(): ?string
    {
        return collect($this->variants)
            ->map(fn (CheapestPriceVariant $variant): ?string => $variant->lowestPrice())
            ->sortBy(fn (?string $price): float => (float) $price)
            ->first();
    }
}
