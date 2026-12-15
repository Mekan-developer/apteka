<?php

namespace App\Actions\Pharmacies;

use App\Repositories\PharmacyRepository;

class ListKeyPharmacyNamesAction
{
    public function __construct(private readonly PharmacyRepository $pharmacies) {}

    /**
     * The names the pages mark with a star; a pharmacy name is unique.
     *
     * @return list<string>
     */
    public function handle(): array
    {
        return array_values($this->pharmacies->keyNamesById());
    }
}
