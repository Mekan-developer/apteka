<?php

namespace App\Services\Analytics;

use App\Services\Prices\Parsing\LatinTransliterator;

/**
 * The dictionary of drugs: every position with the names the sheets give it.
 */
class DrugDictionaryService
{
    public function __construct(
        private readonly PriceCatalogueService $catalogues,
        private readonly LatinTransliterator $transliterator,
    ) {}

    /**
     * @return list<CatalogueGroup> Alphabetically.
     */
    public function search(string $query = ''): array
    {
        $matches = PriceCatalogue::matcher($query, $this->transliterator);

        return array_values(array_filter($this->catalogues->catalogue()->groups, $matches));
    }

    /**
     * Sources listing the drug on the last date.
     */
    public function sourcesNow(CatalogueGroup $group): int
    {
        $now = $this->catalogues->catalogue()->currentUploadId();

        return $now === null ? 0 : count($group->pharmaciesIn($now));
    }
}
