<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Analytics\BulkPriceSearchController;
use App\Http\Controllers\Analytics\DrugDictionaryController;
use App\Http\Controllers\Analytics\DrugMatchController;
use App\Http\Controllers\Analytics\MarketController;
use App\Http\Controllers\Analytics\PresenceTrendController;
use App\Http\Controllers\Analytics\PriceAuditController;
use App\Http\Controllers\Analytics\PriceSearchController;
use App\Http\Controllers\Analytics\SupplierAssortmentController;
use App\Http\Controllers\CheapestPriceController;
use App\Http\Controllers\DrugSynonymController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PharmacyController;
use App\Http\Controllers\PriceHistoryController;
use App\Http\Controllers\PriceItemController;
use App\Http\Controllers\PriceUploadController;
use App\Http\Controllers\PriceUploadSheetController;
use Illuminate\Support\Facades\Route;

// Nothing is public: guests are sent to the login page.
Route::get('/', HomeController::class)->middleware('auth')->name('home');

Route::put('locale', LocaleController::class)->name('locale.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('cheapest-prices', CheapestPriceController::class)->middleware(['can:view-prices', 'throttle:search'])->name('cheapest-prices');

    Route::patch('price-items/{price_item}', [PriceItemController::class, 'update'])->middleware('can:edit-prices')->name('price-items.update');

    Route::middleware('can:manage-prices')->group(function () {
        Route::get('price-history', PriceHistoryController::class)->name('price-history');

        Route::resource('price-uploads', PriceUploadController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::post('price-uploads/{price_upload}/activate', [PriceUploadController::class, 'activate'])->name('price-uploads.activate');
        Route::resource('synonyms', DrugSynonymController::class)->only(['index', 'store', 'destroy']);
        Route::get('pharmacies', [PharmacyController::class, 'index'])->name('pharmacies.index');
        Route::patch('pharmacies/{pharmacy}/key', [PharmacyController::class, 'toggleKey'])->name('pharmacies.toggle-key');

        Route::prefix('analytics')->name('analytics.')->group(function () {
            Route::get('/', PriceSearchController::class)->middleware('throttle:search')->name('search');

            Route::middleware('throttle:analytics')->group(function () {
                Route::get('bulk', BulkPriceSearchController::class)->name('bulk');
                Route::get('market', MarketController::class)->name('market');
                Route::get('trends', PresenceTrendController::class)->name('trends');
                Route::get('assortment', SupplierAssortmentController::class)->name('assortment');
                Route::get('dictionary', DrugDictionaryController::class)->name('dictionary');
                Route::get('audit', PriceAuditController::class)->name('audit');
            });

            Route::get('matches', [DrugMatchController::class, 'index'])->name('matches.index');
            Route::post('matches/decisions', [DrugMatchController::class, 'store'])->name('matches.store');
            Route::post('matches/decisions/undo', [DrugMatchController::class, 'undo'])->name('matches.undo');
            Route::post('matches/decisions/import', [DrugMatchController::class, 'import'])->name('matches.import');
            Route::delete('matches/decisions/{decision}', [DrugMatchController::class, 'destroy'])->name('matches.destroy');
        });

        Route::scopeBindings()->group(function () {
            Route::get('price-uploads/{price_upload}/sheets/{sheet}', [PriceUploadSheetController::class, 'show'])->name('price-uploads.sheets.show');
            Route::put('price-uploads/{price_upload}/sheets/{sheet}', [PriceUploadSheetController::class, 'update'])->name('price-uploads.sheets.update');
        });
    });

    Route::middleware('can:manage-admins')->group(function () {
        Route::get('admins', [AdminController::class, 'index'])->name('admins.index');
        Route::post('admins', [AdminController::class, 'store'])->name('admins.store');

        Route::middleware('can:manage-admin,admin')->group(function () {
            Route::patch('admins/{admin}/status', [AdminController::class, 'toggleStatus'])->name('admins.toggle-status');
            Route::delete('admins/{admin}', [AdminController::class, 'destroy'])->name('admins.destroy');
        });
    });
});

require __DIR__.'/settings.php';
