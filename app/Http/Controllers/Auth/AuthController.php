<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Controller de Autenticación
 * Equivalente a AuthController.cs en .NET
 */
class AuthController extends Controller
{
    public function __construct(
        private AuthService $authService
    ) {}

    /**
     * POST /api/auth/register
     * Registra un nuevo usuario
     * 
     * @param RegisterRequest $request
     * @return JsonResponse
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->register($request->validated());
            
            return response()->json([
                'status' => 'Success',
                'message' => $result['message'],
                'user_id' => $result['user']->id,
                'username' => $result['user']->name,
            ], 201);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'status' => 'Error',
                'message' => $e->getMessage(),
            ], 409); // 409 Conflict
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'Error',
                'message' => 'Error al crear el usuario.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/auth/login
     * Autentica un usuario y retorna token
     * 
     * @param LoginRequest $request
     * @return JsonResponse
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login($request->validated());

            return response()->json([
                'status' => 'Success',
                'message' => $result['message'],
                'user_id' => $result['user']->id,
                'username' => $result['user']->name,
                'roles' => $result['roles'],
                'token' => $result['token'],
                'expiration' => $result['expiration'],
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'Error',
                'message' => 'Nombre de usuario o contraseña incorrectos.',
                'errors' => $e->errors(),
            ], 401); // 401 Unauthorized
        }
    }

    /**
     * POST /api/auth/logout
     * Cierra la sesión del usuario actual
     * Requiere autenticación (middleware auth:sanctum)
     * 
     * @return JsonResponse
     */
    public function logout(): JsonResponse
    {
        $user = auth()->user();
        $this->authService->logout($user);

        return response()->json([
            'status' => 'Success',
            'message' => 'Sesión cerrada exitosamente.',
        ], 200);
    }

    /**
     * POST /api/auth/logout-all
     * Cierra sesión en todos los dispositivos
     * Revoca todos los tokens del usuario
     * 
     * @return JsonResponse
     */
    public function logoutAll(): JsonResponse
    {
        $user = auth()->user();
        $this->authService->logoutAll($user);

        return response()->json([
            'status' => 'Success',
            'message' => 'Sesión cerrada en todos los dispositivos.',
        ], 200);
    }

    /**
     * POST /api/auth/refresh
     * Refresca el token del usuario
     * 
     * @return JsonResponse
     */
    public function refresh(): JsonResponse
    {
        $user = auth()->user();
        $result = $this->authService->refreshToken($user);

        return response()->json([
            'status' => 'Success',
            'message' => 'Token refrescado exitosamente.',
            'token' => $result['token'],
            'expiration' => $result['expiration'],
        ], 200);
    }

    /**
     * GET /api/auth/me
     * Obtiene información del usuario autenticado
     * 
     * @return JsonResponse
     */
    public function me(): JsonResponse
    {
        $user = auth()->user();
        $userData = $this->authService->me($user);

        return response()->json([
            'status' => 'Success',
            'data' => $userData,
        ], 200);
    }

    /**
     * POST /api/auth/verify-password
     * Verifica la contraseña del usuario (para re-autenticación)
     * Útil antes de acciones sensibles
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function verifyPassword(\Illuminate\Http\Request $request): JsonResponse
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        $user = auth()->user();
        $isValid = $this->authService->verifyPassword($user, $request->password);

        if ($isValid) {
            return response()->json([
                'status' => 'Success',
                'message' => 'Contraseña verificada.',
                'valid' => true,
            ], 200);
        }

        return response()->json([
            'status' => 'Error',
            'message' => 'Contraseña incorrecta.',
            'valid' => false,
            ], 401);
    }
}