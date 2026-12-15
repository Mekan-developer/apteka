<?php

namespace App\Actions\Pharmacies;

use App\Models\Pharmacy;
use App\Repositories\PharmacyRepository;

class ToggleKeyPharmacyAction
{
    public function __construct(private readonly PharmacyRepository $pharmacies) {}

    /**
     * Mark a pharmacy as key or take the mark away; returns the new state.
     */
    public function handle(Pharmacy $pharmacy): bool
    {
        $this->pharmacies->setKey($pharmacy, ! $pharmacy->is_key);

        return $pharmacy->is_key;
    }
}
