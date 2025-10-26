<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ControllerController;
use App\Http\Controllers\Api\ModuleController;
use App\Http\Controllers\Api\CommandController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Authentication routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    
    // Controllers
    Route::apiResource('controllers', ControllerController::class);
    
    // Modules
    Route::get('/controllers/{controllerId}/modules', [ModuleController::class, 'index']);
    Route::post('/controllers/{controllerId}/modules', [ModuleController::class, 'store']);
    Route::get('/modules/{id}', [ModuleController::class, 'show']);
    Route::put('/modules/{id}', [ModuleController::class, 'update']);
    Route::delete('/modules/{id}', [ModuleController::class, 'destroy']);
    Route::get('/modules/{id}/readings', [ModuleController::class, 'readings']);
    Route::get('/modules/{id}/stats', [ModuleController::class, 'stats']);
    
    // Commands
    Route::post('/modules/{moduleId}/command', [CommandController::class, 'send']);
    Route::get('/commands/{commandId}/status', [CommandController::class, 'status']);
    Route::get('/controllers/{controllerId}/commands', [CommandController::class, 'history']);
});
