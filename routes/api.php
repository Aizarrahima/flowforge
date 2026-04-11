<?php

use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\StreamController;
use App\Http\Controllers\Api\WorkflowController;
use App\Http\Controllers\Api\WorkflowRunController;
use Illuminate\Support\Facades\Route;

// Auth routes
Route::prefix('auth')->middleware('throttle:auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::post('refresh', [AuthController::class, 'refresh']);
    });
});

// Protected routes — accept JWT (external clients) or session (Inertia SPA)
Route::middleware(['auth:api,web', 'throttle:api'])->group(function () {

    // Admin & Editor bisa CRUD workflow
    Route::middleware('role:admin,editor')->group(function () {
        Route::post('workflows', [WorkflowController::class, 'store']);
        Route::put('workflows/{id}', [WorkflowController::class, 'update']);
        Route::patch('workflows/{id}', [WorkflowController::class, 'update']);
        Route::delete('workflows/{id}', [WorkflowController::class, 'destroy']);
        Route::post('workflows/{id}/rollback', [WorkflowController::class, 'rollback']);
    });

    // Semua role bisa lihat workflow
    Route::get('workflows', [WorkflowController::class, 'index']);
    Route::get('workflows/{id}', [WorkflowController::class, 'show']);

    // Admin & Editor bisa trigger workflow
    Route::middleware(['role:admin,editor', 'throttle:workflow-trigger'])->group(function () {
        Route::post('workflows/{workflowId}/trigger', [WorkflowRunController::class, 'trigger']);
    });

    // Semua role bisa lihat run history
    Route::get('workflows/{workflowId}/runs', [WorkflowRunController::class, 'index']);
    Route::get('workflows/{workflowId}/runs/{id}', [WorkflowRunController::class, 'show']);

    // Dashboard
    Route::get('dashboard/health', [DashboardController::class, 'health']);

    // SSE Real-time streams
    Route::middleware('auth.sse')->group(function () {
        Route::get('stream/runs', [StreamController::class, 'workflowRuns']);
        Route::get('stream/runs/{runId}', [StreamController::class, 'runStatus']);
    });

    // AI Features
    Route::post('ai/generate-workflow', [AiController::class, 'generateWorkflow']);
});
