<?php

namespace App\Services\Analytics;

use App\Services\Prices\Parsing\LatinTransliterator;
use Closure;

/**
 * Every drug of the compared dates with each pharmacy's lowest price on every date: what the analytics tabs count.
 */
final readonly class PriceCatalogue
{
    /**
     * @param  list<int>  $uploadIds  The compared dates, oldest first; the last one holds the current prices.
     * @param  array<string, CatalogueGroup>  $groups  Group id => group.
     * @param  array<string, string>  $groupOfPosition  Position key => id of the group it belongs to.
     * @param  array<int, list<int>>  $pharmacyIdsByUpload  Upload id => pharmacies with any prices in it.
     * @param  array<int, string>  $pharmacyNames
     * @param  int|null  $ownPharmacyId  Our own price list: shown apart, never a market source.
     */
    public function __construct(
        public array $uploadIds,
        public array $groups,
        public array $groupOfPosition,
        public array $pharmacyIdsByUpload,
        public array $pharmacyNames,
        public ?int $ownPharmacyId,
    ) {}

    public function isEmpty(): bool
    {
        return $this->uploadIds === [];
    }

    public function currentUploadId(): ?int
    {
        return $this->uploadIds === [] ? null : $this->uploadIds[array_key_last($this->uploadIds)];
    }

    public function previousUploadId(): ?int
    {
        return count($this->uploadIds) < 2 ? null : $this->uploadIds[count($this->uploadIds) - 2];
    }

    public function groupOf(string $positionKey): ?CatalogueGroup
    {
        $id = $this->groupOfPosition[$positionKey] ?? null;

        return $id === null ? null : $this->groups[$id];
    }

    public function pharmacyName(int $pharmacyId): string
    {
        return $this->pharmacyNames[$pharmacyId] ?? (string) $pharmacyId;
    }

    public function hasPricesIn(int $pharmacyId, int $uploadId): bool
    {
        return in_array($pharmacyId, $this->pharmacyIdsByUpload[$uploadId] ?? [], true);
    }

    /**
     * Pharmacies with prices on every date, as a set: only they show how presence really changed.
     *
     * @return array<int, true>
     */
    public function commonPharmacies(bool $withOwn = true): array
    {
        $common = $this->pharmacyIdsByUpload === [] ? [] : array_intersect(...array_values($this->pharmacyIdsByUpload));
        $set = array_fill_keys($common, true);

        if (! $withOwn && $this->ownPharmacyId !== null) {
            unset($set[$this->ownPharmacyId]);
        }

        return $set;
    }

    /**
     * Every pharmacy with prices on any date except our own, as a set.
     *
     * @return array<int, true>
     */
    public function marketPharmacies(): array
    {
        $set = array_fill_keys(array_merge(...array_values($this->pharmacyIdsByUpload ?: [[]])), true);

        if ($this->ownPharmacyId !== null) {
            unset($set[$this->ownPharmacyId]);
        }

        return $set;
    }

    /**
     * @return array<int, true>|null The own pharmacy as a set; null when there is none.
     */
    public function ownSet(): ?array
    {
        return $this->ownPharmacyId === null ? null : [$this->ownPharmacyId => true];
    }

    /**
     * Our own lowest price of the drug in the upload.
     */
    public function ownPriceIn(CatalogueGroup $group, int $uploadId): ?float
    {
        $own = $this->ownSet();

        return $own === null ? null : $group->lowestPriceIn($uploadId, $own);
    }

    public function ownSells(CatalogueGroup $group, int $uploadId): bool
    {
        return $this->ownPharmacyId !== null && array_key_exists($this->ownPharmacyId, $group->prices[$uploadId] ?? []);
    }

    /**
     * A filter for names typed by the visitor: every word must occur in one of the drug's names.
     * Latin letters are also read as Cyrillic («enap» finds «Энап»); a group id matches as typed.
     *
     * @return Closure(CatalogueGroup): bool
     */
    public static function matcher(string $query, LatinTransliterator $transliterator): Closure
    {
        $query = trim($query);

        if ($query === '') {
            return fn (CatalogueGroup $group): bool => true;
        }

        $variants = [self::words($query)];
        $cyrillic = $transliterator->toCyrillic($query);

        if ($cyrillic !== null) {
            $variants[] = self::words($cyrillic);
        }

        $lowered = mb_strtolower($query);

        return function (CatalogueGroup $group) use ($variants, $lowered): bool {
            if (str_contains(mb_strtolower($group->id), $lowered)) {
                return true;
            }

            foreach ($variants as $words) {
                if ($words !== [] && array_all($words, fn (string $word): bool => str_contains($group->searchText, $word))) {
                    return true;
                }
            }

            return false;
        };
    }

    /**
     * Text as the filters compare it: lowercase, «ё» as «е», a decimal comma as a point, only letters, digits and points.
     */
    public static function searchable(string $text): string
    {
        $text = str_replace(['ё', ','], ['е', '.'], mb_strtolower($text));

        return trim((string) preg_replace('/[^\p{L}\p{N}.]+/u', ' ', $text));
    }

    /**
     * @return list<string>
     */
    private static function words(string $text): array
    {
        $words = explode(' ', self::searchable($text));

        return array_values(array_filter($words, fn (string $word): bool => $word !== ''));
    }
}
