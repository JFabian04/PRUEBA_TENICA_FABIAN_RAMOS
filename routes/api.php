<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FileController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\GroupController;
use App\Http\Controllers\Api\Admin\StorageQuotaController;
use App\Http\Controllers\Api\Admin\BlockedExtensionController;
use Illuminate\Support\Facades\Route;

// Rutas públicas
Route::post('/login', [AuthController::class, 'login']);

// Rutas protegidas con Sanctum
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    
    // Files - Disponible para todos los usuarios autenticados
    Route::get('/files', [FileController::class, 'index']);
    Route::post('/files/upload', [FileController::class, 'upload']);
    Route::get('/files/{file}/download', [FileController::class, 'download']);
    Route::delete('/files/{file}', [FileController::class, 'destroy']);
    Route::get('/storage-info', [FileController::class, 'storageInfo']);

    // Admin Routes - Solo para administradores
    Route::middleware('admin')->prefix('admin')->group(function () {
        // Users Management
        Route::apiResource('users', UserController::class);
        Route::post('users/{user}/groups', [UserController::class, 'assignGroups']);
        Route::put('users/{user}/quota', [UserController::class, 'updateQuota']);
        
        // Groups Management
        Route::apiResource('groups', GroupController::class);
        
        // Storage Quotas Management
        Route::post('storage-quotas/sync', [StorageQuotaController::class, 'sync']);
        Route::apiResource('storage-quotas', StorageQuotaController::class)->except(['store', 'destroy']);
        
        // Blocked Extensions Management
        Route::apiResource('blocked-extensions', BlockedExtensionController::class);
    });
});
