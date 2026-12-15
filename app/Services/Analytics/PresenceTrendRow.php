<?php

namespace App\Services\Analytics;

/**
 * How many sources listed one drug on every date and how that changed.
 */
final readonly class PresenceTrendRow
{
    /**
     * @param  list<int>  $sources  Oldest first.
     * @param  list<int>  $changes  Between each date and the next.
     * @param  float|null  $netChangePercent  Of the sources on the first date; null when there were none.
     * @param  list<float|null>  $lowestPrices  The lowest price among the sources on each date.
     */
    public function __construct(
        public CatalogueGroup $group,
        public array $sources,
        public array $changes,
        public int $netChange,
        public ?float $netChangePercent,
        public array $lowestPrices,
    ) {}

    public function grew(): bool
    {
        return array_any($this->changes, fn (int $change): bool => $change > 0);
    }

    public function shrank(): bool
    {
        return array_any($this->changes, fn (int $change): bool => $change < 0);
    }
}
