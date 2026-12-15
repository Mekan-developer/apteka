<?php

namespace App\Http\Resources\Analytics;

use App\Models\PriceUploadSheet;
use App\Support\ExcelColumn;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * How one price sheet was read, columns as Excel letters.
 *
 * @mixin PriceUploadSheet
 */
class PriceAuditSheetResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'upload_id' => $this->price_upload_id,
            'sheet_name' => $this->sheet_name,
            'status' => $this->status->value,
            'header_row' => $this->header_row,
            'name_column' => $this->name_col === null ? null : ExcelColumn::name($this->name_col),
            'price_column' => $this->price_col === null ? null : ExcelColumn::name($this->price_col),
            'discounted_price_column' => $this->price_discounted_col === null ? null : ExcelColumn::name($this->price_discounted_col),
            'rows_parsed' => $this->rows_parsed,
            'error' => $this->error,
        ];
    }
}
