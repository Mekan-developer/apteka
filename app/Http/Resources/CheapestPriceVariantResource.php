<?php

namespace App\Http\Resources;

use App\Services\Prices\CheapestPriceVariant;
use App\Support\DoseLabel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin CheapestPriceVariant
 */
class CheapestPriceVariantResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->position->key(),
            'drug_name' => Str::ucfirst($this->position->drugName),
            'dosage_form' => $this->position->dosageForm?->value,
            'dosage_form_label' => $this->position->dosageForm?->label(),
            'dose' => $this->position->dose,
            'dose_label' => DoseLabel::format($this->position->dose),
            'pack_count' => $this->position->packCount,
            'pharmacies_count' => $this->pharmaciesCount,
            'offers' => SearchOfferResource::collection($this->offers)->resolve($request),
        ];
    }
}
