<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Src\Presentation\Http\Controllers\Api\V1\InventoryController;
use Src\Presentation\Http\Controllers\Api\V1\ProductController;
use Src\Presentation\Http\Controllers\Api\V1\SyncController;

Route::prefix('v1')->group(function (): void {

    // Health check (public liveness probe only)
    Route::get('health', static fn () => response()->json(['status' => 'ok']));

    Route::middleware(['api.token', 'throttle:300,1'])->group(function (): void {

        // Products
        Route::get('products', [ProductController::class, 'index']);
        Route::get('products/{sku}', [ProductController::class, 'show']);
        Route::delete('products/{sku}', [ProductController::class, 'destroy']);

        // Sync (extra rate limit: these fan out to Shopify)
        Route::prefix('sync')->middleware('throttle:60,1')->group(function (): void {
            Route::post('product', [SyncController::class, 'syncProduct']);
            Route::post('bulk', [SyncController::class, 'bulkSync']);
            Route::post('bulk/immediate', [SyncController::class, 'bulkSyncImmediate']);
        });

        // Inventory
        Route::put('inventory', [InventoryController::class, 'update']);
    });
});
