<?php

namespace App\Services\Analytics;

/**
 * One drug of the analytics: a position (see PositionKey) together with the positions an admin merged into it.
 */
final class CatalogueGroup
{
    /**
     * @param  string  $id  The key of the position with the most products: the group's identity.
     * @param  string  $name  The name the sheets give the drug most often, e.g. «Энап 5мг таб №60».
     * @param  list<string>  $positions  Keys of every position in the group.
     * @param  array<string, int>  $spellings  Every name the sheets give it => how many products carry it.
     * @param  array<int, array<int, float|null>>  $prices  Upload id => pharmacy id => its lowest price; null when listed without a price.
     * @param  string  $searchText  Lowercase names the filters look in.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly array $positions,
        public readonly array $spellings,
        public readonly array $prices,
        public readonly string $searchText,
    ) {}

    public function key(): PositionKey
    {
        /** @var PositionKey */
        return PositionKey::parse($this->id);
    }

    /**
     * The pharmacies that list the drug in the upload, with their lowest prices.
     *
     * @param  array<int, true>|null  $only  Pharmacy ids to keep; null keeps all.
     * @return array<int, float|null>
     */
    public function pharmaciesIn(int $uploadId, ?array $only = null): array
    {
        $pharmacies = $this->prices[$uploadId] ?? [];

        return $only === null ? $pharmacies : array_intersect_key($pharmacies, $only);
    }

    /**
     * The lowest valid price in the upload among the pharmacies.
     *
     * @param  array<int, true>|null  $only
     */
    public function lowestPriceIn(int $uploadId, ?array $only = null): ?float
    {
        $prices = array_filter($this->pharmaciesIn($uploadId, $only), fn (?float $price): bool => $price !== null);

        return $prices === [] ? null : min($prices);
    }
}
