<?php

namespace App\Services\Analytics;

use App\Services\Prices\Parsing\LatinTransliterator;

/**
 * How many sources listed each drug on every date: drugs appearing in or disappearing from the price lists.
 */
class PresenceTrendService
{
    public function __construct(
        private readonly PriceCatalogueService $catalogues,
        private readonly LatinTransliterator $transliterator,
    ) {}

    /**
     * @param  'all'|'up'|'down'|'gone'|'new'  $direction  Kept when the change happened in at least one interval.
     * @param  bool  $commonOnly  Only sources with prices on every date, so a missing upload is not read as a change.
     */
    public function trends(string $query = '', string $direction = 'all', int $minSources = 1, bool $commonOnly = true): PresenceTrendReport
    {
        $catalogue = $this->catalogues->catalogue();
        $sources = $commonOnly ? $catalogue->commonPharmacies() : null;
        $matches = PriceCatalogue::matcher($query, $this->transliterator);
        $rows = [];

        foreach ($catalogue->groups as $group) {
            if (! $matches($group)) {
                continue;
            }

            $counts = array_map(fn (int $uploadId): int => count($group->pharmaciesIn($uploadId, $sources)), $catalogue->uploadIds);

            if ($counts === [] || max($counts) < $minSources) {
                continue;
            }

            $changes = [];

            for ($i = 1; $i < count($counts); $i++) {
                $changes[] = $counts[$i] - $counts[$i - 1];
            }

            $kept = match ($direction) {
                'up' => array_any($changes, fn (int $change): bool => $change > 0),
                'down' => array_any($changes, fn (int $change): bool => $change < 0),
                'new' => array_any($changes, fn (int $change, int $i): bool => $counts[$i] === 0 && $change > 0),
                'gone' => array_any($changes, fn (int $change, int $i): bool => $counts[$i + 1] === 0 && $change < 0),
                default => array_any($changes, fn (int $change): bool => $change !== 0),
            };

            if (! $kept) {
                continue;
            }

            $net = $counts[count($counts) - 1] - $counts[0];

            $rows[] = new PresenceTrendRow(
                group: $group,
                sources: $counts,
                changes: $changes,
                netChange: $net,
                netChangePercent: $counts[0] > 0 ? 100 * $net / $counts[0] : null,
                lowestPrices: array_map(fn (int $uploadId): ?float => $group->lowestPriceIn($uploadId, $sources), $catalogue->uploadIds),
            );
        }

        $peak = fn (PresenceTrendRow $row): int => max([0, ...array_map('abs', $row->changes)]);

        usort($rows, fn (PresenceTrendRow $a, PresenceTrendRow $b): int => [$peak($b), abs($b->netChange)] <=> [$peak($a), abs($a->netChange)]
            ?: strnatcasecmp($a->group->name, $b->group->name));

        $compared = $sources === null
            ? count(array_unique(array_merge(...array_values($catalogue->pharmacyIdsByUpload ?: [[]]))))
            : count($sources);

        return new PresenceTrendReport($rows, $compared);
    }
}
