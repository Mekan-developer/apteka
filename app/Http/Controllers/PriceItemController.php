<?php

namespace App\Http\Controllers;

use App\Http\Requests\Prices\UpdatePriceItemRequest;
use App\Models\PriceItem;
use App\Services\Prices\PriceItemService;
use Illuminate\Http\RedirectResponse;

class PriceItemController extends Controller
{
    /**
     * Correct the name and the price of a product found by the search.
     */
    public function update(UpdatePriceItemRequest $request, PriceItem $priceItem, PriceItemService $items): RedirectResponse
    {
        $items->correct($priceItem, $request->string('raw_name')->value(), $request->string('price')->value());

        notify('success', __('messages.price_item_updated', ['name' => $priceItem->raw_name]));

        return back(fallback: route('cheapest-prices'));
    }
}
