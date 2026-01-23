<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');


// ============================================================================
// RUTAS PÚBLICAS (Sin autenticación)
// ============================================================================

Route::prefix('auth')->group(function () {
    
    // POST /api/auth/register
    Route::post('/register', [AuthController::class, 'register']);
    
    // POST /api/auth/login
    Route::post('/login', [AuthController::class, 'login']);

});

// ============================================================================
// RUTAS PROTEGIDAS (Requieren autenticación con Sanctum)
// ============================================================================

Route::prefix('auth')->middleware('auth:sanctum')->group(function () {
    
    // POST /api/auth/logout
    Route::post('/logout', [AuthController::class, 'logout']);
    
    // POST /api/auth/logout-all
    Route::post('/logout-all', [AuthController::class, 'logoutAll']);
    
    // POST /api/auth/refresh
    Route::post('/refresh', [AuthController::class, 'refresh']);
    
    // GET /api/auth/me
    Route::get('/me', [AuthController::class, 'me']);
    
    // POST /api/auth/verify-password
    Route::post('/verify-password', [AuthController::class, 'verifyPassword']);
});
