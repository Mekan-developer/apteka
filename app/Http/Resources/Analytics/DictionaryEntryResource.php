<?php

namespace App\Http\Resources\Analytics;

use App\Services\Analytics\CatalogueGroup;
use App\Services\Analytics\DrugDictionaryService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A drug of the dictionary with its names and how many sources list it now.
 *
 * @mixin CatalogueGroup
 */
class DictionaryEntryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'drug' => (new CatalogueGroupResource($this->resource))->resolve($request),
            'positions' => $this->positions,
            'spellings' => array_map('strval', array_keys($this->spellings)),
            'sources_now' => app(DrugDictionaryService::class)->sourcesNow($this->resource),
        ];
    }
}
