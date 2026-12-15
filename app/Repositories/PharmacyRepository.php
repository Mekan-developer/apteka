<?php

namespace App\Repositories;

use App\Models\Pharmacy;
use App\Services\Prices\Parsing\PharmacyContacts;
use Illuminate\Database\Eloquent\Collection;

class PharmacyRepository
{
    /**
     * The pharmacy named after a sheet, created on its first upload, with its remembered column mapping.
     */
    public function findOrCreateByName(string $name): Pharmacy
    {
        return Pharmacy::query()->firstOrCreate(['name' => $name])->load('sheetMapping');
    }

    /**
     * The newest price sheet has the current contacts; a sheet without any keeps the ones known before.
     */
    public function updateContacts(Pharmacy $pharmacy, PharmacyContacts $contacts): void
    {
        if ($contacts->isEmpty()) {
            return;
        }

        $pharmacy->update([
            'phones' => $contacts->phones === [] ? $pharmacy->phones : $contacts->phones,
            'address' => $contacts->address ?? $pharmacy->address,
        ]);
    }

    /**
     * Pharmacy names by id, for labels in the analytics.
     *
     * @return array<int, string>
     */
    public function namesById(): array
    {
        /** @var array<int, string> */
        return Pharmacy::query()->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * Every pharmacy, the key ones first, then alphabetically.
     *
     * @return Collection<int, Pharmacy>
     */
    public function allForAdmin(): Collection
    {
        return Pharmacy::query()->orderByDesc('is_key')->orderByRaw('lower(name)')->get();
    }

    /**
     * Names of the key pharmacies by id.
     *
     * @return array<int, string>
     */
    public function keyNamesById(): array
    {
        /** @var array<int, string> */
        return Pharmacy::query()->where('is_key', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    public function setKey(Pharmacy $pharmacy, bool $isKey): void
    {
        $pharmacy->forceFill(['is_key' => $isKey])->save();
    }

    /**
     * Our own pharmacy, found by its sheet name ignoring case, spaces and punctuation: «Haýyrly Derman» is «HayyrlyDerman».
     */
    public function findOwn(string $name): ?Pharmacy
    {
        $wanted = self::comparable($name);

        if ($wanted === '') {
            return null;
        }

        return Pharmacy::query()->get(['id', 'name'])
            ->first(fn (Pharmacy $pharmacy): bool => self::comparable($pharmacy->name) === $wanted);
    }

    private static function comparable(string $name): string
    {
        return (string) preg_replace('/[^\p{L}\p{N}]+/u', '', str_replace('ý', 'y', mb_strtolower($name)));
    }
}
