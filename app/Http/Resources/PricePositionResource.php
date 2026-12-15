<?php

namespace App\Http\Resources;

use App\Services\Prices\PricePosition;
use App\Support\DoseLabel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * A row of the results table: one position of the drug and how many pharmacies sold it on each date.
 *
 * @mixin PricePosition
 */
class PricePositionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key(),
            'drug_name' => Str::ucfirst($this->drugName),
            'common_name' => $this->commonName(),
            'dosage_form' => $this->dosageForm?->value,
            'dosage_form_label' => $this->dosageForm?->label(),
            'dose' => $this->dose,
            'dose_label' => DoseLabel::format($this->dose),
            'pack_count' => $this->packCount,
            'spellings_count' => count($this->spellings()),
            'pharmacies_per_date' => $this->pharmaciesPerUpload(),
            'lowest_price' => $this->currentLowestPrice(),
        ];
    }
}
