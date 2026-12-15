<?php

namespace App\Services\Analytics;

use App\Enums\DosageForm;

/**
 * Identifies a position of a drug across uploads: its base name, dosage form, dose and pack size as normalized
 * on import, e.g. «энап|tablets|5мг|60». Products of one position are the same drug; prices compare within it.
 */
final readonly class PositionKey
{
    public function __construct(
        public string $baseName,
        public ?DosageForm $dosageForm,
        public ?string $dose,
        public ?int $packCount,
    ) {}

    public static function parse(string $key): ?self
    {
        $parts = explode('|', $key);

        if (count($parts) !== 4 || $parts[0] === '') {
            return null;
        }

        return new self(
            $parts[0],
            $parts[1] === '' ? null : DosageForm::tryFrom($parts[1]),
            $parts[2] === '' ? null : $parts[2],
            $parts[3] === '' ? null : (int) $parts[3],
        );
    }

    public static function of(string $baseName, DosageForm|string|null $dosageForm, ?string $dose, int|string|null $packCount): string
    {
        $form = $dosageForm instanceof DosageForm ? $dosageForm->value : $dosageForm;

        return implode('|', [$baseName, $form ?? '', $dose ?? '', $packCount ?? '']);
    }

    public function toString(): string
    {
        return self::of($this->baseName, $this->dosageForm, $this->dose, $this->packCount);
    }

    /**
     * The key of the same position in the price search, which groups by form, dose and pack only.
     */
    public function searchKey(): string
    {
        return implode('|', [$this->dosageForm->value ?? '', $this->dose ?? '', $this->packCount ?? '']);
    }

    /**
     * Whether the two may be one drug: the same pack size, and a form or dose only one of them gives does not
     * contradict the other. Different base names are for the admin to judge.
     */
    public function isCompatibleWith(self $other): bool
    {
        return $this->packCount === $other->packCount
            && ($this->dosageForm === null || $other->dosageForm === null || $this->dosageForm === $other->dosageForm)
            && ($this->dose === null || $other->dose === null || $this->dose === $other->dose);
    }
}
