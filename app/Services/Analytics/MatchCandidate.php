<?php

namespace App\Services\Analytics;

/**
 * Two drugs of the catalogue that may be one: for an admin to confirm or reject.
 */
final readonly class MatchCandidate
{
    /**
     * @param  int  $score  Trigram similarity of the names in percent; 98 when one name leaves out only the form or dose.
     */
    public function __construct(
        public string $positionA,
        public string $positionB,
        public CatalogueGroup $groupA,
        public CatalogueGroup $groupB,
        public int $score,
    ) {}
}
