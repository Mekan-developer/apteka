<?php

namespace App\Http\Resources;

use App\Models\Pharmacy;
use App\Services\Prices\PriceDates;
use App\Services\Prices\PricePosition;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The details of one position: every offer on every compared date, the names the sheets give it
 * and the pharmacies with the dates they had prices on.
 *
 * @mixin PricePosition
 */
class PricePositionDetailResource extends PricePositionResource
{
    public function __construct(PricePosition $position, private readonly PriceDates $dates)
    {
        parent::__construct($position);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $ingredient = $this->activeIngredient();

        return [
            ...parent::toArray($request),
            'active_ingredient' => $ingredient === null ? null : Str::ucfirst($ingredient),
            'spellings' => $this->spellings(),
            'offers' => PositionOfferResource::collection($this->offers)->resolve($request),
            'pharmacies' => $this->offers
                ->pluck('pharmacy')
                ->filter()
                ->unique('id')
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->map(fn (Pharmacy $pharmacy): array => [
                    'id' => $pharmacy->id,
                    'name' => $pharmacy->name,
                    'phones' => PhoneNumber::list($pharmacy->phones),
                    'address' => $pharmacy->address,
                    'upload_ids' => $this->dates->uploadIdsWith($pharmacy->id),
                ])
                ->values()
                ->all(),
        ];
    }
}
