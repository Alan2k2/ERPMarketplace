<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Treasury\Presentation\Http\Controllers\TreasuryController;

Route::prefix('api/v1/treasury')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:treasury'])
    ->group(function (): void {
        Route::get('/overview', [TreasuryController::class, 'overview']);
        Route::post('/banks', [TreasuryController::class, 'storeBank']);
        Route::post('/banks/{id}/transaction', [TreasuryController::class, 'recordBankTransaction']);
        Route::post('/expenses', [TreasuryController::class, 'storeExpense']);
        Route::post('/expenses/{id}/approve', [TreasuryController::class, 'approveExpense']);
        Route::post('/budgets', [TreasuryController::class, 'storeBudget']);
        Route::post('/budgets/{id}/spend', [TreasuryController::class, 'recordBudgetSpend']);
    });
