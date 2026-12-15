<?php

namespace App\Services\Analytics;

final readonly class SupplierAssortmentReport
{
    /**
     * @param  list<AssortmentRow>  $rows  Kept by the filters, alphabetically.
     * @param  array<string, int>  $counts  Over the whole price list: total, new, gone, price, own.
     * @param  bool  $comparable  Whether the supplier has prices on both dates.
     */
    public function __construct(
        public int $pharmacyId,
        public string $pharmacyName,
        public ?int $beforeUploadId,
        public int $nowUploadId,
        public array $rows,
        public array $counts,
        public bool $comparable,
    ) {}
}
