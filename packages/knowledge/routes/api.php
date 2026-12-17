<?php

use Illuminate\Support\Facades\Route;
use Nubicus\Knowledge\Presentation\Http\Controllers\KnowledgeController;

Route::prefix('api/v1/knowledge')
    ->middleware(['api', 'auth:sanctum', 'tenant.context', 'app.entitled:knowledge'])
    ->group(function (): void {
        Route::get('/articles', [KnowledgeController::class, 'articles']);
        Route::post('/articles', [KnowledgeController::class, 'storeArticle']);
        Route::post('/articles/{id}/publish', [KnowledgeController::class, 'publishArticle']);
        Route::post('/articles/{id}/version', [KnowledgeController::class, 'bumpVersion']);
        Route::post('/articles/{id}/acknowledge', [KnowledgeController::class, 'acknowledgeArticle']);

        Route::get('/posts', [KnowledgeController::class, 'posts']);
        Route::post('/posts', [KnowledgeController::class, 'storePost']);
        Route::post('/posts/{id}/pin', [KnowledgeController::class, 'togglePinPost']);
        Route::delete('/posts/{id}', [KnowledgeController::class, 'deletePost']);
    });
