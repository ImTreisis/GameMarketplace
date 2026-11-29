<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\HomepageController;
use App\Http\Controllers\Api\OrderController;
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

Route::middleware('throttle:6,1')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/cart', [CartController::class, 'index']);
    Route::post('/cart/items', [CartController::class, 'store']);
    Route::patch('/cart/items/{item}', [CartController::class, 'update'])->whereNumber('item');
    Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->whereNumber('item');
    Route::post('/checkout/simulate', [CheckoutController::class, 'simulate']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{orderNumber}', [OrderController::class, 'show']);
});

Route::get('/health', function () {
    DB::connection()->getPdo();

    return response()->json([
        'status' => 'ok',
        'application' => 'PixelVault',
        'database' => 'connected',
    ]);
});
