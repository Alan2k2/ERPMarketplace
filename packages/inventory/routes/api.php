<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Inventory\Presentation\Http\Controllers\ItemController;
use Nubicus\Inventory\Presentation\Http\Controllers\PurchaseOrderController;
use Nubicus\Inventory\Presentation\Http\Controllers\StockMoveController;

Route::prefix('api/v1/inventory')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:inventory'])
    ->group(function (): void {
        Route::get('/bins', [ItemController::class, 'bins'])
            ->middleware('permission:inventory.view');
        Route::post('/bins', [ItemController::class, 'storeBin'])
            ->middleware('permission:inventory.item.manage');
        Route::get('/items', [ItemController::class, 'index'])
            ->middleware('permission:inventory.view');
        Route::get('/reorder-alerts', [ItemController::class, 'reorderAlerts'])
            ->middleware('permission:inventory.view');
        Route::post('/items', [ItemController::class, 'store'])
            ->middleware('permission:inventory.item.manage');

        Route::get('/stock-moves', [StockMoveController::class, 'index'])
            ->middleware('permission:inventory.view');
        Route::post('/stock-moves', [StockMoveController::class, 'store'])
            ->middleware('permission:inventory.stock.move');

        Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])
            ->middleware('permission:inventory.view');
        Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])
            ->middleware('permission:inventory.procurement.manage');
        Route::post('/purchase-orders/{id}/receive', [PurchaseOrderController::class, 'receive'])
            ->middleware('permission:inventory.procurement.manage');
    });
