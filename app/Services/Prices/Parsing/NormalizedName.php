<?php

namespace App\Services\Prices\Parsing;

use App\Enums\DosageForm;

/**
 * A product name prepared for search: the same normalization runs on import and on the search query.
 */
final readonly class NormalizedName
{
    /**
     * @param  string  $normalized  Lowercase name without punctuation.
     * @param  string  $skeleton  Consonants of the base name with repeats collapsed: «аналгин» and «анолгин» → «нлгн».
     * @param  string  $baseName  Name without pack, dose, dosage form and words in parentheses.
     * @param  string|null  $activeIngredient  Words from the first parentheses, e.g. «парацетамол».
     * @param  int|null  $packCount  N from «№N»: prices are only comparable within one pack size.
     * @param  string|null  $dose  Every dose in the name, e.g. «20% 50мл».
     * @param  DosageForm|null  $dosageForm  Tablets, syrup, …: prices are only comparable within one form.
     */
    public function __construct(
        public string $normalized,
        public string $skeleton,
        public string $baseName,
        public ?string $activeIngredient,
        public ?int $packCount,
        public ?string $dose,
        public ?DosageForm $dosageForm = null,
    ) {}

    /**
     * The columns of a price item search reads, derived from the product name.
     *
     * @return array{name_normalized: string, name_skeleton: string, base_name: string, name_compact: string, active_ingredient: string|null, pack_count: int|null, dose: string|null, dosage_form: string|null}
     */
    public function itemAttributes(): array
    {
        return [
            'name_normalized' => $this->normalized,
            'name_skeleton' => mb_substr($this->skeleton, 0, 255),
            'base_name' => $this->baseName,
            'name_compact' => str_replace(' ', '', $this->baseName),
            'active_ingredient' => $this->activeIngredient,
            'pack_count' => $this->packCount,
            'dose' => $this->dose === null ? null : mb_substr($this->dose, 0, 255),
            'dosage_form' => $this->dosageForm?->value,
        ];
    }
}
