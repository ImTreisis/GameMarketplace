<?php

use App\Http\Controllers\Api\HomepageController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/homepage', HomepageController::class);

Route::get('/health', function () {
    DB::connection()->getPdo();

    return response()->json([
        'status' => 'ok',
        'application' => 'PixelVault',
        'database' => 'connected',
    ]);
});
