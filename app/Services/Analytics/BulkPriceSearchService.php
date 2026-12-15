<?php

namespace App\Services\Analytics;

use App\Repositories\PriceItemRepository;
use App\Services\Prices\Parsing\NameNormalizer;
use App\Services\Prices\PriceSearchService;

/**
 * The lowest prices for a list of drug names, on the last date only: an old price is never offered instead.
 * A name is matched to a drug of the dictionary first, then priced. Nothing is priced on a fuzzy guess:
 * when several drugs fit, the visitor chooses.
 */
class BulkPriceSearchService
{
    public function __construct(
        private readonly PriceCatalogueService $catalogues,
        private readonly PriceSearchService $search,
        private readonly PriceItemRepository $items,
        private readonly NameNormalizer $normalizer,
    ) {}

    /**
     * @param  list<array{name: string, choice?: string|null}>  $lines  A choice is a group id the visitor picked for the line.
     * @param  bool  $includeOwn  Whether our own price list may be the cheapest source.
     * @return list<BulkPriceMatch>
     */
    public function match(array $lines, bool $includeOwn = false): array
    {
        $catalogue = $this->catalogues->catalogue();
        $current = $catalogue->currentUploadId();
        $upload = $this->search->dates()->uploads->last();

        if ($current === null || $upload === null) {
            return array_map(fn (array $line): BulkPriceMatch => new BulkPriceMatch($line['name'], 'missing', 'not_found', null, null, null, 0, []), $lines);
        }

        $excluded = $includeOwn || $catalogue->ownPharmacyId === null ? [] : [$catalogue->ownPharmacyId];
        $sources = $excluded === [] ? null : $catalogue->marketPharmacies();
        $byBaseName = [];

        foreach ($catalogue->groups as $group) {
            foreach ($group->positions as $position) {
                $byBaseName[(string) PositionKey::parse($position)?->baseName][$group->id] = $group;
            }
        }

        $chosen = [];

        foreach ($lines as $index => $line) {
            [$exact, $candidates] = $this->candidates($line['name'], $catalogue, $byBaseName);
            $choice = $line['choice'] ?? null;
            $group = match (true) {
                $choice !== null && isset($candidates[$choice]) => $candidates[$choice],
                count($exact) === 1 => reset($exact),
                default => null,
            };
            $chosen[$index] = [$group, $candidates, $choice !== null && $group?->id === $choice];
        }

        $positions = [];

        foreach ($chosen as [$group]) {
            if ($group !== null) {
                foreach ($group->positions as $position) {
                    $positions[$position] = PositionKey::parse($position);
                }
            }
        }

        $offers = $this->items->cheapestOfferPerPosition(
            $upload,
            array_values(array_filter($positions)),
            $excluded,
        );
        $bestByPosition = [];

        foreach ($offers as $offer) {
            $bestByPosition[PositionKey::of($offer->base_name, $offer->dosage_form, $offer->dose, $offer->pack_count)] = $offer;
        }

        $results = [];

        foreach ($lines as $index => $line) {
            [$group, $candidates, $manual] = $chosen[$index];
            $best = null;

            if ($group !== null) {
                foreach ($group->positions as $position) {
                    $offer = $bestByPosition[$position] ?? null;

                    if ($offer !== null && ($best === null || (float) $offer->effective_price < (float) $best->effective_price)) {
                        $best = $offer;
                    }
                }
            }

            $priced = $group === null ? 0 : count(array_filter($group->pharmaciesIn($current, $sources), fn (?float $price): bool => $price !== null));

            $results[] = new BulkPriceMatch(
                name: $line['name'],
                status: match (true) {
                    $group !== null && $best !== null => 'found',
                    $group === null && $candidates !== [] => 'review',
                    default => 'missing',
                },
                reason: match (true) {
                    $group !== null && $best === null => 'no_price',
                    $group !== null && $manual => 'manual',
                    $group !== null => 'dictionary',
                    $candidates !== [] => 'choose',
                    default => 'not_found',
                },
                group: $group,
                best: $best,
                ownPrice: $group === null ? null : $catalogue->ownPriceIn($group, $current),
                sourcesWithPrice: $priced,
                candidates: array_map(fn (CatalogueGroup $candidate): array => [
                    'group' => $candidate,
                    'lowest_price' => $candidate->lowestPriceIn($current, $sources),
                ], array_values(array_slice($candidates, 0, (int) config('prices.analytics.bulk_candidates')))),
            );
        }

        return $results;
    }

    /**
     * The drugs a name may mean: those with exactly its position (exact), then those with the same base name whose
     * form, dose and pack do not contradict it, then — for a name found nowhere — base names sharing its beginning.
     *
     * @param  array<string, array<string, CatalogueGroup>>  $byBaseName
     * @return array{0: array<string, CatalogueGroup>, 1: array<string, CatalogueGroup>}
     */
    private function candidates(string $name, PriceCatalogue $catalogue, array $byBaseName): array
    {
        $normalized = $this->normalizer->normalize($name);

        if ($normalized->baseName === '') {
            return [[], []];
        }

        $wanted = new PositionKey($normalized->baseName, $normalized->dosageForm, $normalized->dose, $normalized->packCount);
        $exactGroup = $catalogue->groupOf($wanted->toString());
        $exact = $exactGroup === null ? [] : [$exactGroup->id => $exactGroup];

        // What the line leaves out may be anything: «Энап 20мг» fits every form and pack of the 20 mg dose.
        $fits = fn (CatalogueGroup $group): bool => array_any($group->positions, function (string $position) use ($wanted): bool {
            $key = PositionKey::parse($position);

            return $key !== null
                && ($wanted->packCount === null || $wanted->packCount === $key->packCount)
                && ($wanted->dosageForm === null || $key->dosageForm === null || $wanted->dosageForm === $key->dosageForm)
                && ($wanted->dose === null || $key->dose === null || $wanted->dose === $key->dose);
        });

        $similar = array_filter($byBaseName[$normalized->baseName] ?? [], $fits);

        if ($exact === [] && $similar === [] && mb_strlen($normalized->baseName) >= 3) {
            $prefix = mb_substr($normalized->baseName, 0, 3);

            foreach ($byBaseName as $baseName => $groups) {
                if (str_starts_with((string) $baseName, $prefix)
                    && (str_contains((string) $baseName, $normalized->baseName) || str_contains($normalized->baseName, (string) $baseName))) {
                    $similar += array_filter($groups, $fits);
                }
            }
        }

        $candidates = $exact + $similar;
        uasort($candidates, fn (CatalogueGroup $a, CatalogueGroup $b): int => strnatcasecmp($a->name, $b->name));

        return [$exact, $exact + $candidates];
    }
}
