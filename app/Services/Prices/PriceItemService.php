<?php

namespace App\Services\Prices;

use App\Models\PriceItem;
use App\Repositories\PriceItemRepository;
use App\Repositories\PriceUploadRepository;
use App\Services\Prices\Parsing\SheetParser;
use Illuminate\Support\Facades\DB;

/**
 * Corrects a product of a price sheet by hand.
 */
class PriceItemService
{
    public function __construct(
        private readonly PriceItemRepository $items,
        private readonly PriceUploadRepository $uploads,
        private readonly SheetParser $parser,
    ) {}

    /**
     * The price is what the buyer pays, as the offer shows it: no discount of the sheet lowers it again.
     * A new name is normalized as on import, so the product moves to the variant (form, dose, pack) it names.
     *
     * @param  string  $price  Decimal string such as "12.50".
     */
    public function correct(PriceItem $item, string $rawName, string $price): void
    {
        $attributes = [];

        if ($rawName !== $item->raw_name) {
            $attributes = ['raw_name' => $rawName, ...$this->parser->normalizeProductName($rawName)->itemAttributes()];
        }

        // An untouched price keeps the full price and the discount it was read with.
        if ((float) $price !== (float) $item->effective_price) {
            $attributes += ['price' => $price, 'price_discounted' => null, 'effective_price' => $price];
        }

        if ($attributes === []) {
            return;
        }

        DB::transaction(function () use ($item, $attributes): void {
            $this->items->update($item, $attributes);
            $this->uploads->touchForItem($item);
        });
    }
}
