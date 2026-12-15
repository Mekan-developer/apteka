<?php

namespace App\Http\Resources;

use App\Services\Prices\PriceSearchResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * The results table: the first positions found and how many there are in all.
 *
 * @mixin PriceSearchResult
 */
class PriceSearchResultResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'positions' => PricePositionResource::collection(
                array_slice($this->positions, 0, (int) config('prices.search.positions_shown')),
            )->resolve($request),
            'total' => count($this->positions),
            'corrected_to' => $this->correctedTo === null
                ? null
                : Str::ucfirst($this->correctedTo),
        ];
    }
}
