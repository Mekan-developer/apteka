<?php

namespace App\Services\Prices;

use App\Models\PriceUpload;
use Illuminate\Database\Eloquent\Collection;

/**
 * The published uploads the search compares — one per date of observation, oldest first — and the pharmacies
 * that have prices in each. The last upload is the active one: the current prices.
 */
final readonly class PriceDates
{
    /**
     * @param  Collection<int, PriceUpload>  $uploads  Oldest first.
     * @param  array<int, list<int>>  $pharmacyIdsByUpload  Upload id => pharmacies with products in it.
     */
    public function __construct(
        public Collection $uploads,
        public array $pharmacyIdsByUpload,
    ) {}

    /**
     * @return list<int>
     */
    public function uploadIds(): array
    {
        return array_values($this->uploads->modelKeys());
    }

    public function isEmpty(): bool
    {
        return $this->uploads->isEmpty();
    }

    public function pharmaciesCountIn(int $uploadId): int
    {
        return count($this->pharmacyIdsByUpload[$uploadId] ?? []);
    }

    /**
     * Pharmacies with prices in the current upload.
     */
    public function currentPharmaciesCount(): int
    {
        $current = $this->uploads->last();

        return $current === null ? 0 : $this->pharmaciesCountIn($current->id);
    }

    /**
     * Pharmacies with prices on every date: only they show how a drug's presence really changed.
     *
     * @return list<int>
     */
    public function commonPharmacyIds(): array
    {
        if ($this->pharmacyIdsByUpload === []) {
            return [];
        }

        return array_values(array_intersect(...array_values($this->pharmacyIdsByUpload)));
    }

    /**
     * Product rows over all dates.
     */
    public function rowsTotal(): int
    {
        return (int) $this->uploads->sum('rows_total');
    }

    /**
     * The uploads in which the pharmacy has prices.
     *
     * @return list<int>
     */
    public function uploadIdsWith(int $pharmacyId): array
    {
        return array_keys(array_filter(
            $this->pharmacyIdsByUpload,
            fn (array $pharmacyIds): bool => in_array($pharmacyId, $pharmacyIds, true),
        ));
    }
}
