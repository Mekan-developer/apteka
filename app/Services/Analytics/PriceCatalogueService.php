<?php

namespace App\Services\Analytics;

use App\Enums\DrugMatchDecisionType;
use App\Models\PriceUpload;
use App\Repositories\DrugMatchDecisionRepository;
use App\Repositories\PharmacyRepository;
use App\Repositories\PriceItemRepository;
use App\Services\Prices\PriceSearchService;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

/**
 * Builds the catalogue the analytics tabs count: every position of the compared dates with each pharmacy's lowest
 * price, positions merged by an admin counted as one drug. Built once per set of uploads and decisions, then cached.
 */
class PriceCatalogueService
{
    private ?PriceCatalogue $catalogue = null;

    public function __construct(
        private readonly PriceSearchService $search,
        private readonly PriceItemRepository $items,
        private readonly PharmacyRepository $pharmacies,
        private readonly DrugMatchDecisionRepository $decisions,
        private readonly CacheRepository $cache,
    ) {}

    public function catalogue(): PriceCatalogue
    {
        if ($this->catalogue !== null) {
            return $this->catalogue;
        }

        $dates = $this->search->dates();
        $cacheKey = implode(':', [
            'analytics.catalogue',
            $dates->uploads->map(fn (PriceUpload $upload): string => $upload->id.'@'.$upload->updated_at?->getTimestamp())->implode(','),
            md5($this->decisions->version()),
            md5((string) config('prices.analytics.own_pharmacy')),
        ]);

        /** @var PriceCatalogue $catalogue */
        $catalogue = $dates->isEmpty()
            ? new PriceCatalogue([], [], [], [], [], null)
            : $this->cache->remember(
                $cacheKey,
                now()->addHours((int) config('prices.analytics.cache_hours')),
                fn (): PriceCatalogue => $this->build($dates->uploadIds(), $dates->pharmacyIdsByUpload),
            );

        return $this->catalogue = $catalogue;
    }

    /**
     * @param  list<int>  $uploadIds
     * @param  array<int, list<int>>  $pharmacyIdsByUpload
     */
    private function build(array $uploadIds, array $pharmacyIdsByUpload): PriceCatalogue
    {
        /** @var array<string, array<string, int>> $spellings */
        $spellings = [];

        foreach ($this->items->positionSpellings($uploadIds) as $row) {
            $key = PositionKey::of($row->base_name, $row->dosage_form, $row->dose, $row->pack_count);
            $spellings[$key][$row->raw_name] = ($spellings[$key][$row->raw_name] ?? 0) + (int) $row->offers;
        }

        /** @var array<string, array<int, array<int, float|null>>> $prices */
        $prices = [];

        foreach ($this->items->positionPrices($uploadIds) as $row) {
            $key = PositionKey::of($row->base_name, $row->dosage_form, $row->dose, $row->pack_count);
            $prices[$key][(int) $row->price_upload_id][(int) $row->pharmacy_id] = $row->price === null ? null : (float) $row->price;
        }

        $offers = array_map(fn (array $names): int => array_sum($names), $spellings);
        $members = $this->mergedPositions(array_keys($spellings), $offers);

        $groups = [];
        $groupOfPosition = [];

        foreach ($members as $positions) {
            usort($positions, fn (string $a, string $b): int => [$offers[$b], $a] <=> [$offers[$a], $b]);
            $id = $positions[0];
            $groupSpellings = [];
            $groupPrices = [];

            foreach ($positions as $position) {
                $groupOfPosition[$position] = $id;

                foreach ($spellings[$position] as $name => $count) {
                    $groupSpellings[$name] = ($groupSpellings[$name] ?? 0) + $count;
                }

                foreach ($prices[$position] ?? [] as $uploadId => $pharmacyPrices) {
                    foreach ($pharmacyPrices as $pharmacyId => $price) {
                        $known = $groupPrices[$uploadId][$pharmacyId] ?? null;
                        $groupPrices[$uploadId][$pharmacyId] = $price === null ? $known : min($price, $known ?? $price);
                    }
                }
            }

            uksort($groupSpellings, fn (int|string $a, int|string $b): int => [$groupSpellings[$b], (string) $a] <=> [$groupSpellings[$a], (string) $b]);
            $baseNames = array_map(fn (string $position): string => (string) PositionKey::parse($position)?->baseName, $positions);

            $groups[$id] = new CatalogueGroup(
                id: $id,
                name: (string) array_key_first($groupSpellings),
                positions: $positions,
                spellings: $groupSpellings,
                prices: $groupPrices,
                searchText: PriceCatalogue::searchable(implode(' ', [...array_map('strval', array_keys($groupSpellings)), ...$baseNames])),
            );
        }

        uasort($groups, fn (CatalogueGroup $a, CatalogueGroup $b): int => strnatcasecmp($a->name, $b->name));

        return new PriceCatalogue(
            uploadIds: $uploadIds,
            groups: $groups,
            groupOfPosition: $groupOfPosition,
            pharmacyIdsByUpload: $pharmacyIdsByUpload,
            pharmacyNames: $this->pharmacies->namesById(),
            ownPharmacyId: $this->pharmacies->findOwn((string) config('prices.analytics.own_pharmacy'))?->id,
        );
    }

    /**
     * The positions as groups after the admins' merges, applied in the order they were taken.
     * A merge naming a position missing from the compared dates waits until it appears.
     *
     * @param  list<string>  $positions
     * @param  array<string, int>  $offers
     * @return list<list<string>>
     */
    private function mergedPositions(array $positions, array $offers): array
    {
        $parent = array_combine($positions, $positions);

        $root = function (string $position) use (&$parent): string {
            while ($parent[$position] !== $position) {
                $parent[$position] = $parent[$parent[$position]];
                $position = $parent[$position];
            }

            return $position;
        };

        foreach ($this->decisions->allInOrder() as $decision) {
            if ($decision->type !== DrugMatchDecisionType::Merge || ! isset($parent[$decision->position_a], $parent[$decision->position_b])) {
                continue;
            }

            [$a, $b] = [$root($decision->position_a), $root($decision->position_b)];

            if ($a !== $b) {
                $parent[$offers[$a] >= $offers[$b] ? $b : $a] = $offers[$a] >= $offers[$b] ? $a : $b;
            }
        }

        $groups = [];

        foreach ($positions as $position) {
            $groups[$root($position)][] = $position;
        }

        return array_values($groups);
    }
}
