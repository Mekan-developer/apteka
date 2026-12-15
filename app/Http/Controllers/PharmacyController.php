<?php

namespace App\Http\Controllers;

use App\Actions\Pharmacies\ListPharmaciesAction;
use App\Actions\Pharmacies\ToggleKeyPharmacyAction;
use App\Http\Resources\PharmacyResource;
use App\Models\Pharmacy;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PharmacyController extends Controller
{
    /**
     * Show every pharmacy, the key ones first.
     */
    public function index(ListPharmaciesAction $listPharmacies): Response
    {
        return Inertia::render('pharmacies/Index', [
            'pharmacies' => PharmacyResource::collection($listPharmacies->handle())->resolve(),
        ]);
    }

    /**
     * Mark a pharmacy as key or take the mark away; the public pages show it right away.
     */
    public function toggleKey(Pharmacy $pharmacy, ToggleKeyPharmacyAction $toggleKey): RedirectResponse
    {
        $isKey = $toggleKey->handle($pharmacy);

        notify('success', __($isKey ? 'messages.pharmacy_key_marked' : 'messages.pharmacy_key_unmarked', ['name' => $pharmacy->name]));

        return to_route('pharmacies.index');
    }
}
