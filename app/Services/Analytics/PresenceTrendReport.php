<?php

namespace App\Services\Analytics;

final readonly class PresenceTrendReport
{
    /**
     * @param  list<PresenceTrendRow>  $rows  The biggest change between two dates first.
     * @param  int  $sourcesCompared  How many sources the counts cover.
     */
    public function __construct(
        public array $rows,
        public int $sourcesCompared,
    ) {}
}
