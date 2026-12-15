<?php

namespace App\Http\Resources;

use App\Models\PriceUpload;
use App\Services\Prices\PriceDates;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The compared dates of observation and the totals over them.
 *
 * @mixin PriceDates
 */
class PriceDatesResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'dates' => $this->uploads->map(fn (PriceUpload $upload): array => [
                'upload_id' => $upload->id,
                'date' => $upload->activated_at?->toIso8601String(),
                'pharmacies_count' => $this->pharmaciesCountIn($upload->id),
            ])->all(),
            'rows_total' => $this->rowsTotal(),
            'pharmacies_count' => $this->currentPharmaciesCount(),
            'common_pharmacies_count' => count($this->commonPharmacyIds()),
        ];
    }
}
