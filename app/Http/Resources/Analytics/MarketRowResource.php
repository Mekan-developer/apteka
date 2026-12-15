<?php

namespace App\Http\Resources\Analytics;

use App\Services\Analytics\MarketRow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MarketRow
 */
class MarketRowResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'drug' => (new CatalogueGroupResource($this->group))->resolve($request),
            'sources' => $this->sources,
            'sources_change' => $this->sourcesChange,
            'sources_change_percent' => self::round($this->sourcesChangePercent),
            'prices' => array_map(self::round(...), $this->prices),
            'price_change' => self::round($this->priceChange),
            'price_change_percent' => self::round($this->priceChangePercent),
            'lost' => array_map(fn (array $lost): array => [...$lost, 'price' => self::round($lost['price'])], $this->lost),
            'current' => array_map(fn (array $current): array => [...$current, 'price' => self::round($current['price'])], $this->current),
            'own_prices' => array_map(self::round(...), $this->ownPrices),
        ];
    }

    public static function round(?float $value): ?float
    {
        return $value === null ? null : round($value, 2);
    }
}
