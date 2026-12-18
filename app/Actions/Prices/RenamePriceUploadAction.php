<?php

namespace App\Actions\Prices;

use App\Models\PriceUpload;
use App\Repositories\PriceUploadRepository;

class RenamePriceUploadAction
{
    public function __construct(private readonly PriceUploadRepository $uploads) {}

    /**
     * Change the name the upload is shown under; the stored file and its products stay as they are.
     */
    public function handle(PriceUpload $upload, string $name): void
    {
        $this->uploads->rename($upload, $name);
    }
}
