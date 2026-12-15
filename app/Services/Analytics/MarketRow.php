<?php

namespace App\Services\Analytics;

/**
 * One drug in the market tab: its sources and prices on every date and what changed over the period.
 */
final readonly class MarketRow
{
    /**
     * @param  list<int>  $sources  Sources listing the drug on each date, oldest first.
     * @param  list<float|null>  $prices  The chosen price on each date.
     * @param  list<array{pharmacy: string, price: float|null, has_upload: bool}>  $lost  Sources that listed it at the start of the period and not at its end, with their price then.
     * @param  list<array{pharmacy: string, price: float|null}>  $current  Sources listing it at the end of the period.
     * @param  list<float|null>  $ownPrices  Our own price on each date.
     */
    public function __construct(
        public CatalogueGroup $group,
        public array $sources,
        public int $sourcesChange,
        public ?float $sourcesChangePercent,
        public array $prices,
        public ?float $priceChange,
        public ?float $priceChangePercent,
        public array $lost,
        public array $current,
        public array $ownPrices,
    ) {}
}
