<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserController;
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

// ============================================================================
// RUTAS PROTEGIDAS (Requieren autenticación)
// ============================================================================

Route::middleware(['auth:sanctum', 'role:User'])->group(function () {
    
    // ========================================================================
    // PROYECTOS (6 endpoints)
    // ========================================================================
    Route::prefix('projects')->group(function () {
        Route::get('/', [ProjectController::class, 'index']);
        Route::get('/search', [ProjectController::class, 'search']);
        Route::post('/', [ProjectController::class, 'store']);
        Route::get('/{project}', [ProjectController::class, 'show']);
        Route::put('/{project}', [ProjectController::class, 'update']);
        Route::delete('/{project}', [ProjectController::class, 'destroy']);
        Route::get('/{project}/statistics', [ProjectController::class, 'statistics']);
    });
    
    // ========================================================================
    // MIEMBROS DE PROYECTO (6 endpoints)
    // ========================================================================
    Route::prefix('projects/{project}/members')->group(function () {
        Route::get('/', [ProjectMemberController::class, 'index']);
        Route::get('/{member}', [ProjectMemberController::class, 'show']);
        Route::post('/', [ProjectMemberController::class, 'store']);
        Route::put('/{member}', [ProjectMemberController::class, 'update']);
        Route::delete('/{member}', [ProjectMemberController::class, 'destroy']);
        Route::post('/leave', [ProjectMemberController::class, 'leave']);
    });
    
    // ========================================================================
    // TAREAS (8 endpoints)
    // ========================================================================
    Route::prefix('projects/{project}/tasks')->scopeBindings()->group(function () {
        Route::get('/', [TaskController::class, 'index']);
        Route::get('/{task}', [TaskController::class, 'show']);
        Route::post('/', [TaskController::class, 'store']);
        Route::put('/{task}', [TaskController::class, 'update']);
        Route::delete('/{task}', [TaskController::class, 'destroy']);
        Route::get('/statistics', [TaskController::class, 'statistics']);
    });
    
    // Acciones rápidas de tareas
    Route::patch('/tasks/{task}/complete', [TaskController::class, 'complete']);
    Route::patch('/tasks/{task}/pending', [TaskController::class, 'markAsPending']);
    
    // ========================================================================
    // USUARIOS (10 endpoints)
    // ========================================================================
    Route::prefix('users')->group(function () {
        // Búsqueda (todos los usuarios autenticados)
        Route::get('/search', [UserController::class, 'search']);
        
        // Mi perfil
        Route::get('/me', [UserController::class, 'profile']);
        Route::put('/me', [UserController::class, 'updateProfile']);
        Route::post('/me/change-password', [UserController::class, 'changePassword']);
        
        Route::middleware('role:Admin')->group(function () {
            Route::get('/', [UserController::class, 'index']);
            Route::get('/{user}', [UserController::class, 'show']);
            Route::get('/{user}/roles', [UserController::class, 'getRoles']);
            Route::put('/{user}/roles', [UserController::class, 'updateRoles']);
            Route::delete('/{user}', [UserController::class, 'destroy']);
        });
      
    });
});