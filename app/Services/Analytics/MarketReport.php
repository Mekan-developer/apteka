<?php

namespace App\Services\Analytics;

/**
 * The drugs of one market mode and how many drugs every mode has.
 */
final readonly class MarketReport
{
    /**
     * @param  list<MarketRow>  $rows  Sorted as the filters ask.
     * @param  array<string, int>  $counts  Mode value => drugs in it.
     */
    public function __construct(
        public array $rows,
        public array $counts,
        public int $fromUploadId,
        public int $toUploadId,
    ) {}
}
