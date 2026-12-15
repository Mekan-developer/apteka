<?php

namespace App\Services\Analytics;

use App\Services\Prices\Parsing\LatinTransliterator;

/**
 * Market signals between two dates: drugs that disappeared from the sources, became scarcer, dearer or cheaper.
 * Our own price list never counts as a source; its prices are shown apart.
 */
class MarketAnalyticsService
{
    public function __construct(
        private readonly PriceCatalogueService $catalogues,
        private readonly LatinTransliterator $transliterator,
    ) {}

    public function analyse(MarketFilters $filters): ?MarketReport
    {
        $catalogue = $this->catalogues->catalogue();
        $uploadIds = $catalogue->uploadIds;

        if ($uploadIds === []) {
            return null;
        }

        $to = in_array($filters->toUploadId, $uploadIds, true) ? $filters->toUploadId : $uploadIds[array_key_last($uploadIds)];
        $from = in_array($filters->fromUploadId, $uploadIds, true) ? $filters->fromUploadId : ($catalogue->previousUploadId() ?? $to);
        $j = (int) array_search($from, $uploadIds, true);
        $k = (int) array_search($to, $uploadIds, true);

        $sources = $filters->commonOnly ? $catalogue->commonPharmacies(withOwn: false) : $catalogue->marketPharmacies();
        $matches = PriceCatalogue::matcher($filters->query, $this->transliterator);
        $current = $catalogue->currentUploadId();

        $all = [];

        foreach ($catalogue->groups as $group) {
            if (! $matches($group)) {
                continue;
            }

            $days = array_map(fn (int $uploadId): array => $group->pharmaciesIn($uploadId, $sources), $uploadIds);
            $x = $days[$j];
            $y = $days[$k];
            $ownNow = $current !== null && $catalogue->ownSells($group, $current);

            if (max(count($x), count($y)) < $filters->minSources
                || ($filters->own === 'yes' && ! $ownNow)
                || ($filters->own === 'no' && $ownNow)) {
                continue;
            }

            $pricedBoth = array_keys(array_filter($x, fn (?float $price, int $pharmacy): bool => $price !== null && ($y[$pharmacy] ?? null) !== null, ARRAY_FILTER_USE_BOTH));
            $prices = array_map(fn (array $day): ?float => $this->metric(
                array_filter($filters->paired ? array_intersect_key($day, array_flip($pricedBoth)) : $day, fn (?float $price): bool => $price !== null),
                $filters->metric,
            ), $days);

            $sourcesChange = count($y) - count($x);
            $priceChange = $prices[$j] === null || $prices[$k] === null ? null : $prices[$k] - $prices[$j];
            $gone = count($x) > 0 && count($y) === 0;
            $shortage = $sourcesChange < 0 && $priceChange !== null && $priceChange > 0;

            $flags = [
                MarketMode::All->value => true,
                MarketMode::Gone->value => $gone,
                MarketMode::Reduced->value => count($x) > 0 && count($y) > 0 && $sourcesChange < 0,
                MarketMode::Shortage->value => $shortage,
                MarketMode::PriceUp->value => $priceChange !== null && $priceChange > 0,
                MarketMode::PriceDown->value => $priceChange !== null && $priceChange < 0,
                MarketMode::New->value => count($x) === 0 && count($y) > 0,
                MarketMode::Expanded->value => $sourcesChange > 0,
                MarketMode::Returned->value => $k >= 2 && count($days[$k]) > 0 && count($days[$k - 1]) === 0
                    && array_any(array_slice($days, 0, $k - 1), fn (array $day): bool => $day !== []),
                MarketMode::Import->value => $gone || $shortage,
            ];

            $all[] = [$flags, new MarketRow(
                group: $group,
                sources: array_map('count', $days),
                sourcesChange: $sourcesChange,
                sourcesChangePercent: $this->percent(count($x), count($y)),
                prices: $prices,
                priceChange: $priceChange,
                priceChangePercent: $this->percent($prices[$j], $prices[$k]),
                lost: array_map(fn (int $pharmacy): array => [
                    'pharmacy' => $catalogue->pharmacyName($pharmacy),
                    'price' => $x[$pharmacy],
                    'has_upload' => $catalogue->hasPricesIn($pharmacy, $to),
                ], $this->sortedByName($catalogue, array_keys(array_diff_key($x, $y)))),
                current: array_map(fn (int $pharmacy): array => [
                    'pharmacy' => $catalogue->pharmacyName($pharmacy),
                    'price' => $y[$pharmacy],
                ], $this->sortedByName($catalogue, array_keys($y))),
                ownPrices: array_map(fn (int $uploadId): ?float => $catalogue->ownPriceIn($group, $uploadId), $uploadIds),
            )];
        }

        $counts = [];

        foreach (MarketMode::cases() as $mode) {
            $counts[$mode->value] = count(array_filter($all, fn (array $entry): bool => $entry[0][$mode->value]));
        }

        $rows = array_values(array_map(
            fn (array $entry): MarketRow => $entry[1],
            array_filter($all, fn (array $entry): bool => $entry[0][$filters->mode->value]),
        ));

        return new MarketReport($this->sorted($rows, $filters), $counts, $from, $to);
    }

    /**
     * @param  array<int, float|null>  $prices
     * @param  'min'|'med'|'avg'|'max'|string  $metric
     */
    private function metric(array $prices, string $metric): ?float
    {
        $values = array_values(array_filter($prices, fn (?float $price): bool => $price !== null));

        if ($values === []) {
            return null;
        }

        sort($values);
        $count = count($values);

        return match ($metric) {
            'max' => $values[$count - 1],
            'avg' => array_sum($values) / $count,
            'med' => ($values[intdiv($count - 1, 2)] + $values[intdiv($count, 2)]) / 2,
            default => $values[0],
        };
    }

    private function percent(int|float|null $from, int|float|null $to): ?float
    {
        return $from === null || $to === null || $from <= 0 ? null : 100 * ($to - $from) / $from;
    }

    /**
     * @param  list<int>  $pharmacyIds
     * @return list<int>
     */
    private function sortedByName(PriceCatalogue $catalogue, array $pharmacyIds): array
    {
        usort($pharmacyIds, fn (int $a, int $b): int => strnatcasecmp($catalogue->pharmacyName($a), $catalogue->pharmacyName($b)));

        return $pharmacyIds;
    }

    /**
     * «По значимости» puts the strongest signal of the mode first: the biggest price rise, the largest drop of sources…
     *
     * @param  list<MarketRow>  $rows
     * @return list<MarketRow>
     */
    private function sorted(array $rows, MarketFilters $filters): array
    {
        if ($filters->sort === 'name') {
            usort($rows, fn (MarketRow $a, MarketRow $b): int => strnatcasecmp($a->group->name, $b->group->name));

            return $rows;
        }

        $score = fn (MarketRow $row): ?float => match (true) {
            $filters->sort === 'pct' => $row->priceChangePercent,
            $filters->sort === 'abs' => $row->priceChange,
            $filters->sort === 'sources' => (float) $row->sourcesChange,
            $filters->sort === 'share' => $row->sourcesChangePercent,
            in_array($filters->mode, [MarketMode::PriceUp, MarketMode::Shortage], true) => $row->priceChangePercent,
            $filters->mode === MarketMode::PriceDown => -($row->priceChangePercent ?? 0),
            $filters->mode->isDecline() => (float) -$row->sourcesChange,
            default => (float) $row->sourcesChange,
        };

        // Fewer sources sorts the steepest drop first when the mode is about declines.
        $ascending = in_array($filters->sort, ['sources', 'share'], true) && in_array($filters->mode, [MarketMode::Gone, MarketMode::Reduced], true);

        usort($rows, function (MarketRow $a, MarketRow $b) use ($score, $ascending): int {
            $first = $score($a) ?? ($ascending ? INF : -INF);
            $second = $score($b) ?? ($ascending ? INF : -INF);

            return ($ascending ? $first <=> $second : $second <=> $first) ?: strnatcasecmp($a->group->name, $b->group->name);
        });

        return $rows;
    }
}
