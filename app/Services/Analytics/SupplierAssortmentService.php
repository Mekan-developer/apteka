<?php

namespace App\Services\Analytics;

use App\Repositories\PharmacyRepository;
use App\Services\Prices\Parsing\LatinTransliterator;

/**
 * One supplier's price list on the last two dates: what appeared, disappeared or changed price, next to our prices.
 */
class SupplierAssortmentService
{
    public function __construct(
        private readonly PriceCatalogueService $catalogues,
        private readonly LatinTransliterator $transliterator,
        private readonly PharmacyRepository $pharmacies,
    ) {}

    /**
     * The suppliers to choose from: every pharmacy with prices on any compared date, the key ones first, then alphabetically.
     *
     * @return array<int, string>
     */
    public function suppliers(): array
    {
        $catalogue = $this->catalogues->catalogue();
        $ids = array_unique(array_merge(...array_values($catalogue->pharmacyIdsByUpload ?: [[]])));
        $names = array_intersect_key($catalogue->pharmacyNames, array_flip($ids));
        uasort($names, 'strnatcasecmp');

        return array_intersect_key($names, $this->pharmacies->keyNamesById()) + $names;
    }

    /**
     * @param  'all'|'changed'|'new'|'gone'|'price'|'same'|'own'  $change
     */
    public function compare(?int $pharmacyId, string $query = '', string $change = 'all'): ?SupplierAssortmentReport
    {
        $catalogue = $this->catalogues->catalogue();
        $now = $catalogue->currentUploadId();
        $suppliers = $this->suppliers();

        if ($now === null || $suppliers === []) {
            return null;
        }

        $pharmacyId = $pharmacyId !== null && isset($suppliers[$pharmacyId]) ? $pharmacyId : (int) array_key_first($suppliers);
        $before = $catalogue->previousUploadId();
        $comparable = $before !== null && $catalogue->hasPricesIn($pharmacyId, $before) && $catalogue->hasPricesIn($pharmacyId, $now);
        $supplier = [$pharmacyId => true];
        $matches = PriceCatalogue::matcher($query, $this->transliterator);
        $all = [];

        foreach ($catalogue->groups as $group) {
            $listedBefore = $before !== null && $group->pharmaciesIn($before, $supplier) !== [];
            $listedNow = $group->pharmaciesIn($now, $supplier) !== [];

            if (! $listedBefore && ! $listedNow) {
                continue;
            }

            $priceBefore = $before === null ? null : $group->lowestPriceIn($before, $supplier);
            $priceNow = $group->lowestPriceIn($now, $supplier);

            $all[] = new AssortmentRow(
                group: $group,
                change: match (true) {
                    ! $comparable => AssortmentChange::Single,
                    ! $listedBefore => AssortmentChange::New,
                    ! $listedNow => AssortmentChange::Gone,
                    $priceBefore === null || $priceNow === null => AssortmentChange::Unknown,
                    abs($priceBefore - $priceNow) > 0.0001 => AssortmentChange::Price,
                    default => AssortmentChange::Same,
                },
                supplierBefore: $priceBefore,
                supplierNow: $priceNow,
                ownBefore: $before === null ? null : $catalogue->ownPriceIn($group, $before),
                ownNow: $catalogue->ownPriceIn($group, $now),
                ownSellsNow: $catalogue->ownSells($group, $now),
            );
        }

        $counted = fn (AssortmentChange $type): int => count(array_filter($all, fn (AssortmentRow $row): bool => $row->change === $type));

        $rows = array_values(array_filter($all, fn (AssortmentRow $row): bool => $matches($row->group) && match ($change) {
            'all' => true,
            'changed' => $row->change->isChange(),
            'own' => $row->ownSellsNow,
            default => $row->change->value === $change,
        }));

        return new SupplierAssortmentReport(
            pharmacyId: $pharmacyId,
            pharmacyName: $suppliers[$pharmacyId],
            beforeUploadId: $before,
            nowUploadId: $now,
            rows: $rows,
            counts: [
                'total' => count($all),
                'new' => $counted(AssortmentChange::New),
                'gone' => $counted(AssortmentChange::Gone),
                'price' => $counted(AssortmentChange::Price),
                'own' => count(array_filter($all, fn (AssortmentRow $row): bool => $row->ownSellsNow)),
            ],
            comparable: $comparable,
        );
    }
}
