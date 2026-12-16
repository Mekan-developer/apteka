<?php

namespace App\Services\Prices;

use App\Enums\DosageForm;
use App\Models\PriceItem;
use Illuminate\Database\Eloquent\Collection;

/**
 * One normalized position of a drug — a dosage form, dose and pack size («Энап · 5 мг · таблетки · №60») —
 * with its offers in every shown upload. Prices are only comparable within one position.
 */
final readonly class PricePosition
{
    /**
     * @param  string  $drugName  The words the products' base names share, e.g. «азитромицин».
     * @param  string|null  $dose  As normalized on import, e.g. «200мг 5мл»; null when the names give none.
     * @param  int|null  $packCount  Null for products whose name gives no pack size.
     * @param  Collection<int, PriceItem>  $offers  Every offer of the position in the shown uploads, cheapest first.
     * @param  list<int>  $uploadIds  The shown uploads, oldest first; the last one holds the current prices.
     * @param  float  $relevance  How closely the best product of the position matches the query.
     */
    public function __construct(
        public string $drugName,
        public ?DosageForm $dosageForm,
        public ?string $dose,
        public ?int $packCount,
        public Collection $offers,
        public array $uploadIds,
        public float $relevance,
    ) {}

    /**
     * Identifies the position within one search, e.g. in the address of its details.
     */
    public function key(): string
    {
        return implode('|', [$this->dosageForm->value ?? '', $this->dose ?? '', $this->packCount ?? '']);
    }

    /**
     * How many pharmacies sold the position in each shown upload, oldest first.
     *
     * @return list<int>
     */
    public function pharmaciesPerUpload(): array
    {
        return array_map(fn (int $uploadId): int => $this->pharmaciesIn($uploadId), $this->uploadIds);
    }

    public function pharmaciesIn(int $uploadId): int
    {
        return $this->offers->where('price_upload_id', $uploadId)->pluck('pharmacy_id')->unique()->count();
    }

    /**
     * How many pharmacies sold the position in any of the shown uploads.
     */
    public function pharmaciesCount(): int
    {
        return $this->offers->pluck('pharmacy_id')->unique()->count();
    }

    /**
     * Each pharmacy's cheapest offer in the upload, cheapest first.
     *
     * @return Collection<int, PriceItem>
     */
    public function cheapestPerPharmacyIn(int $uploadId): Collection
    {
        return $this->offers->where('price_upload_id', $uploadId)->unique('pharmacy_id')->values();
    }

    /**
     * The lowest price in the current upload, e.g. "12.50"; null when nobody sells the position now.
     */
    public function currentLowestPrice(): ?string
    {
        $uploadId = $this->uploadIds[array_key_last($this->uploadIds)] ?? null;

        return $this->offers->firstWhere('price_upload_id', $uploadId)?->effective_price;
    }

    /**
     * The names the price sheets give the position, the most frequent first.
     *
     * @return list<array{name: string, offers_count: int}>
     */
    public function spellings(): array
    {
        $counts = array_count_values($this->offers->pluck('raw_name')->all());
        uksort($counts, fn (int|string $a, int|string $b): int => [$counts[$b], (string) $a] <=> [$counts[$a], (string) $b]);

        return array_map(
            fn (string $name, int $count): array => ['name' => $name, 'offers_count' => $count],
            array_map('strval', array_keys($counts)),
            array_values($counts),
        );
    }

    /**
     * The most frequent name of the position in the price sheets, e.g. «Энап 5мг таб №60».
     */
    public function commonName(): string
    {
        return $this->spellings()[0]['name'] ?? '';
    }

    /**
     * The active ingredient given by most of the offers; null otherwise. A word in brackets is read as the ingredient
     * on import, so one sheet's «(рус)» must not name the ingredient of the whole position.
     */
    public function activeIngredient(): ?string
    {
        $counts = array_count_values(array_filter($this->offers->pluck('active_ingredient')->all()));
        arsort($counts);
        $ingredient = array_key_first($counts);

        return $ingredient !== null && $this->offers->count() < $counts[$ingredient] * 2 ? (string) $ingredient : null;
    }
}
