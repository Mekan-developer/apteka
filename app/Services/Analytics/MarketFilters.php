<?php

namespace App\Services\Analytics;

/**
 * What the market tab compares and lists.
 */
final readonly class MarketFilters
{
    /**
     * @param  int|null  $fromUploadId  The start of the period; null is the date before the last.
     * @param  int|null  $toUploadId  The end of the period; null is the last date.
     * @param  'min'|'med'|'avg'|'max'  $metric  How the sources' prices make one price.
     * @param  'auto'|'pct'|'abs'|'sources'|'share'|'name'  $sort
     * @param  bool  $commonOnly  Only sources with prices on every date.
     * @param  bool  $paired  Prices only of sources with a price on both dates of the period.
     * @param  'all'|'yes'|'no'  $own  Whether our price list has the drug on the last date.
     */
    public function __construct(
        public MarketMode $mode = MarketMode::Gone,
        public ?int $fromUploadId = null,
        public ?int $toUploadId = null,
        public string $metric = 'min',
        public string $sort = 'auto',
        public int $minSources = 1,
        public bool $commonOnly = false,
        public bool $paired = false,
        public string $own = 'all',
        public string $query = '',
    ) {}
}
