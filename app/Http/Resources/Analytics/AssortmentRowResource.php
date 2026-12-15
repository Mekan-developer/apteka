<?php

namespace App\Http\Resources\Analytics;

use App\Services\Analytics\AssortmentRow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AssortmentRow
 */
class AssortmentRowResource extends JsonResource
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
            'change' => $this->change->value,
            'supplier_before' => MarketRowResource::round($this->supplierBefore),
            'supplier_now' => MarketRowResource::round($this->supplierNow),
            'own_before' => MarketRowResource::round($this->ownBefore),
            'own_now' => MarketRowResource::round($this->ownNow),
            'difference' => MarketRowResource::round($this->difference()),
        ];
    }
}
