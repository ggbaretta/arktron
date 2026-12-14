<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\PurchaseController;
use App\Http\Middleware\RequireApiKey;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('v1')->group(function () {
    Route::middleware('throttle:api')->group(function () {
        Route::get('/purchases', [PurchaseController::class, 'index']);
        Route::get('/purchases/{reference}', [PurchaseController::class, 'show']);
    });

    Route::post('/purchases', [PurchaseController::class, 'store'])
        ->middleware([RequireApiKey::class, 'throttle:ingestion']);
});
