<?php

namespace App\Http\Resources\Analytics;

use App\Services\Analytics\CatalogueGroup;
use App\Support\DoseLabel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * A drug as every analytics table names it, with where its prices open in the search.
 *
 * @mixin CatalogueGroup
 */
class CatalogueGroupResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $key = $this->key();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'drug_name' => Str::ucfirst($key->baseName),
            'dosage_form_label' => $key->dosageForm?->label(),
            'dose_label' => DoseLabel::format($key->dose),
            'pack_count' => $key->packCount,
            'positions_count' => count($this->positions),
            'spellings_count' => count($this->spellings),
            'search' => ['q' => $key->baseName, 'position' => $key->searchKey()],
        ];
    }
}
