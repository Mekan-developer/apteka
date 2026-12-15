<?php

namespace App\Actions\Pharmacies;

use App\Models\Pharmacy;
use App\Repositories\PharmacyRepository;
use Illuminate\Database\Eloquent\Collection;

class ListPharmaciesAction
{
    public function __construct(private readonly PharmacyRepository $pharmacies) {}

    /**
     * @return Collection<int, Pharmacy>
     */
    public function handle(): Collection
    {
        return $this->pharmacies->allForAdmin();
    }
}
