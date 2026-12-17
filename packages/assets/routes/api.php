<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Assets\Presentation\Http\Controllers\AssetsGovernanceController;

Route::prefix('api/v1/assets')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:assets'])
    ->group(function (): void {
        Route::get('/register', [AssetsGovernanceController::class, 'assets'])
            ->middleware('permission:assets.view');
        Route::post('/register', [AssetsGovernanceController::class, 'storeAsset'])
            ->middleware('permission:assets.manage');
        Route::post('/register/{id}/depreciate', [AssetsGovernanceController::class, 'postDepreciation'])
            ->middleware('permission:assets.depreciation.post');
        Route::post('/register/{id}/status', [AssetsGovernanceController::class, 'updateAssetStatus'])
            ->middleware('permission:assets.manage');

        Route::get('/compliance', [AssetsGovernanceController::class, 'compliance'])
            ->middleware('permission:assets.view');
        Route::post('/compliance', [AssetsGovernanceController::class, 'storeCompliance'])
            ->middleware('permission:governance.manage');
        Route::post('/compliance/{id}/complete', [AssetsGovernanceController::class, 'completeCompliance'])
            ->middleware('permission:governance.manage');

        Route::get('/workflow-rules', [AssetsGovernanceController::class, 'workflowRules'])
            ->middleware('permission:assets.view');
        Route::post('/workflow-rules', [AssetsGovernanceController::class, 'storeWorkflowRule'])
            ->middleware('permission:governance.manage');

        Route::get('/bi-summary', [AssetsGovernanceController::class, 'biSummary'])
            ->middleware('permission:bi.view');
    });
