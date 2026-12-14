<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WooCommerceWebhookController;
use App\Http\Middleware\RequireApiKey;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::prefix('v1')->group(function () {
    Route::middleware('throttle:api')->group(function () {
        Route::get('/purchases', [PurchaseController::class, 'index']);
        Route::get('/purchases/{reference}', [PurchaseController::class, 'show']);

        Route::get('/reports/summary', [ReportController::class, 'summary'])->name('reports.summary');
        Route::get('/reports/customers', [ReportController::class, 'customers'])->name('reports.customers');
        Route::get('/reports/products', [ReportController::class, 'products'])->name('reports.products');
    });

    Route::post('/purchases', [PurchaseController::class, 'store'])
        ->middleware([RequireApiKey::class, 'throttle:ingestion']);

    Route::post('/integrations/woocommerce/webhook', WooCommerceWebhookController::class)
        ->middleware('throttle:ingestion');
});
