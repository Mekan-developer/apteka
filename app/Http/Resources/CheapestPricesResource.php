<?php

namespace App\Http\Resources;

use App\Services\Prices\CheapestPrices;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin CheapestPrices
 */
class CheapestPricesResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'variants' => CheapestPriceVariantResource::collection($this->variants)->resolve($request),
            'summary' => $this->variants === [] ? null : [
                'variants_count' => count($this->variants),
                'pharmacies_count' => $this->pharmaciesCount,
                'lowest_price' => $this->lowestPrice(),
            ],
            'corrected_to' => $this->correctedTo === null ? null : Str::ucfirst($this->correctedTo),
        ];
    }
}
