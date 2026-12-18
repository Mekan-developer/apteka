<?php

namespace App\Repositories;

use App\Enums\PriceUploadSheetStatus;
use App\Enums\PriceUploadStatus;
use App\Models\PriceItem;
use App\Models\PriceUpload;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PriceUploadRepository
{
    /**
     * Uploads search used or uses, newest first, for the price history.
     *
     * @return Collection<int, PriceUpload>
     */
    public function recentPublished(int $limit): Collection
    {
        return PriceUpload::query()
            ->whereIn('status', [PriceUploadStatus::Active, PriceUploadStatus::Archived])
            ->whereNotNull('activated_at')
            ->latest('activated_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Uploads that hold products, oldest first.
     *
     * @return Collection<int, PriceUpload>
     */
    public function withProducts(): Collection
    {
        return PriceUpload::query()
            ->whereIn('status', [PriceUploadStatus::NeedsReview, PriceUploadStatus::Active, PriceUploadStatus::Archived])
            ->oldest('id')
            ->get();
    }

    /**
     * The upload search uses; the database allows only one.
     */
    public function findActive(): ?PriceUpload
    {
        return PriceUpload::query()->where('status', PriceUploadStatus::Active)->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): PriceUpload
    {
        return PriceUpload::query()->create($attributes);
    }

    /**
     * The upload as it is now, locked until the transaction ends; null when it was deleted meanwhile.
     */
    public function findForUpdate(PriceUpload $upload): ?PriceUpload
    {
        return PriceUpload::query()->lockForUpdate()->find($upload->id);
    }

    public function rename(PriceUpload $upload, string $name): void
    {
        $upload->update(['original_filename' => $name]);
    }

    /**
     * Mark the item's upload as changed: the analytics are cached until an upload changes.
     */
    public function touchForItem(PriceItem $item): void
    {
        PriceUpload::query()->whereKey($item->price_upload_id)->touch();
    }

    /**
     * The database deletes the sheets, products and discounts of the upload with it.
     */
    public function delete(PriceUpload $upload): void
    {
        $upload->delete();
    }

    /**
     * Newest uploads first, with who uploaded them, how many sheets are already processed and how many
     * of them wait for a check.
     *
     * @return LengthAwarePaginator<int, PriceUpload>
     */
    public function paginateForAdmin(int $perPage = 20): LengthAwarePaginator
    {
        return PriceUpload::query()
            ->with('user:id,name')
            ->withCount([
                'sheets',
                'sheets as sheets_to_review_count' => fn (Builder $query) => $query->where('status', PriceUploadSheetStatus::NeedsReview),
            ])
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * The upload with its sheets in workbook order, for the progress and review screen.
     */
    public function loadWithSheets(PriceUpload $upload): PriceUpload
    {
        return $upload
            ->load(['user:id,name', 'sheets' => fn ($query) => $query->orderBy('sheet_index')])
            ->loadCount('sheets');
    }

    public function markProcessing(PriceUpload $upload, int $sheetsTotal): void
    {
        $upload->update([
            'status' => PriceUploadStatus::Processing,
            'sheets_total' => $sheetsTotal,
            'sheets_ok' => 0,
            'rows_total' => 0,
        ]);
    }

    public function markImported(PriceUpload $upload, int $sheetsOk, int $rowsTotal): void
    {
        $upload->update([
            'status' => PriceUploadStatus::NeedsReview,
            'sheets_ok' => $sheetsOk,
            'rows_total' => $rowsTotal,
        ]);
    }

    public function markFailed(PriceUpload $upload): void
    {
        $upload->update(['status' => PriceUploadStatus::Failed]);
    }

    public function updateTotals(PriceUpload $upload, int $sheetsOk, int $rowsTotal): void
    {
        $upload->update(['sheets_ok' => $sheetsOk, 'rows_total' => $rowsTotal]);
    }

    /**
     * The upload search used so far becomes history.
     */
    public function archiveActive(): void
    {
        PriceUpload::query()
            ->where('status', PriceUploadStatus::Active)
            ->update(['status' => PriceUploadStatus::Archived]);
    }

    public function activate(PriceUpload $upload): void
    {
        $upload->update(['status' => PriceUploadStatus::Active, 'activated_at' => now()]);
    }
}
