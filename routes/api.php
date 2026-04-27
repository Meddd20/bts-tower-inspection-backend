<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InspectionController;
use App\Http\Controllers\Api\PhotoController;
use App\Http\Controllers\Api\SyncController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Inspections
    Route::get('/inspections', [InspectionController::class, 'index']);
    Route::get('/inspections/updates', [InspectionController::class, 'updates']);
    Route::get('/inspections/{id}', [InspectionController::class, 'show']);
    Route::post('/inspections/sync', [InspectionController::class, 'sync']);
    Route::patch('/inspections/{id}/status', [InspectionController::class, 'updateStatus']);

    // Photos
    Route::post('/photos/upload', [PhotoController::class, 'upload']);
    Route::delete('/photos/{id}', [PhotoController::class, 'destroy']);

    // Sync
    Route::get('/sync/last', [SyncController::class, 'last']);
});
