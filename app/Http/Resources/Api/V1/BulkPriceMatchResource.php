<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Analytics\CatalogueGroupResource;
use App\Http\Resources\Analytics\MarketRowResource;
use App\Services\Analytics\BulkPriceMatch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The lowest price found for one line of a bulk list.
 *
 * @mixin BulkPriceMatch
 */
class BulkPriceMatchResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'status' => $this->status,
            'reason' => $this->reason,
            'drug' => $this->group === null ? null : (new CatalogueGroupResource($this->group))->resolve($request),
            'best' => $this->best === null ? null : [
                'price' => $this->best->effective_price,
                'pharmacy' => $this->best->pharmacy?->name,
                'raw_name' => $this->best->raw_name,
                'manufacturer' => $this->best->manufacturer,
                'source_row' => $this->best->source_row,
            ],
            'own_price' => MarketRowResource::round($this->ownPrice),
            'sources_with_price' => $this->sourcesWithPrice,
            'candidates' => array_map(fn (array $candidate): array => [
                'drug' => (new CatalogueGroupResource($candidate['group']))->resolve($request),
                'lowest_price' => MarketRowResource::round($candidate['lowest_price']),
            ], $this->candidates),
        ];
    }
}
