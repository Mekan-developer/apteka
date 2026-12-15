<?php

namespace App\Http\Resources;

use App\Models\PriceItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of a pharmacy's price sheet on one date, in the details of a position.
 *
 * @mixin PriceItem
 */
class PositionOfferResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'upload_id' => $this->price_upload_id,
            'pharmacy_id' => $this->pharmacy_id,
            'raw_name' => $this->raw_name,
            'manufacturer' => $this->manufacturer,
            'price' => $this->price,
            'price_discounted' => $this->price_discounted,
            'effective_price' => $this->effective_price,
            'goods_discount_percent' => $this->goods_discount_percent,
            'discount_note' => $this->discount_note,
            'source_row' => $this->source_row,
            'sheet_discounts' => $this->whenLoaded(
                'sheetDiscounts',
                fn (): array => DiscountRuleResource::collection($this->resource->getRelation('sheetDiscounts'))->resolve($request),
            ),
        ];
    }
}
