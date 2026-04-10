<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\WorkflowController;
use App\Http\Controllers\Api\WorkflowRunController;
use Illuminate\Support\Facades\Route;

// Auth routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::post('refresh', [AuthController::class, 'refresh']);
    });
});

// Protected routes
Route::middleware('auth:api')->group(function () {
    // Workflow CRUD + rollback
    Route::apiResource('workflows', WorkflowController::class);
    Route::post('workflows/{id}/rollback', [WorkflowController::class, 'rollback']);

    // Workflow runs
    Route::apiResource('workflows/{workflowId}/runs', WorkflowRunController::class)
        ->only(['index', 'show']);
    Route::post('workflows/{workflowId}/trigger', [WorkflowRunController::class, 'trigger']);
});
