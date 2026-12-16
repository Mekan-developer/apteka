<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * The first page after signing in: the price uploads for those who manage them, the price search for the others.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        return to_route($request->user()?->can('manage-prices') ? 'price-uploads.index' : 'cheapest-prices');
    }
}
