<?php

use App\Http\Controllers\Api\HomepageController;
use App\Http\Controllers\Api\ProductCatalogController;
use App\Http\Controllers\Api\ProductDetailController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/homepage', HomepageController::class);
Route::get('/products', [ProductCatalogController::class, 'index']);
Route::get('/search', [ProductCatalogController::class, 'search']);
Route::get('/catalog-filters', [ProductCatalogController::class, 'filters']);
Route::get('/products/{slug}/offers', [ProductDetailController::class, 'offers']);
Route::get('/products/{slug}', [ProductDetailController::class, 'show']);

Route::get('/health', function () {
    DB::connection()->getPdo();

    return response()->json([
        'status' => 'ok',
        'application' => 'PixelVault',
        'database' => 'connected',
    ]);
});
