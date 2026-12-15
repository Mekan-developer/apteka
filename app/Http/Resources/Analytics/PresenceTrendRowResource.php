<?php

namespace App\Http\Resources\Analytics;

use App\Services\Analytics\PresenceTrendRow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PresenceTrendRow
 */
class PresenceTrendRowResource extends JsonResource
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
            'changes' => $this->changes,
            'net_change' => $this->netChange,
            'net_change_percent' => MarketRowResource::round($this->netChangePercent),
            'lowest_prices' => array_map(MarketRowResource::round(...), $this->lowestPrices),
        ];
    }
}
