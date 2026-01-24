<?php

namespace App\Http\Controllers;

use App\Exceptions\NotFoundException;
use App\Http\Requests\User\ChangePasswordRequest;
use App\Http\Requests\User\ManageUserRolesRequest;
use App\Http\Requests\User\UpdateUserProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controller para gestión de Usuarios
 * Equivalente a UserController.cs en .NET
 */
class UserController extends Controller
{
    public function __construct(
        private UserService $userService
    ) {
        
    }

    /**
     * GET /api/users/search?q={term}
     * Busca usuarios por nombre o email
     */
    public function search(Request $request): JsonResponse
    {
        $searchTerm = $request->query('q', '');
        
        if (strlen($searchTerm) < 2) {
            return response()->json([
                'message' => 'El término de búsqueda debe tener al menos 2 caracteres.'
            ], 400);
        }

        $users = $this->userService->searchUsers($searchTerm);

        return response()->json(
            UserResource::collection($users)
        );
    }

    /**
     * GET /api/users/me
     * Obtiene el perfil del usuario actual
     */
    public function profile(): JsonResponse
    {
        try {
            $userId = auth()->id();
            $profile = $this->userService->getMyProfile($userId);

            return response()->json($profile);
        } catch (NotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * PUT /api/users/me
     * Actualiza el perfil del usuario actual
     */
    public function updateProfile(UpdateUserProfileRequest $request): JsonResponse
    {
        try {
            $userId = auth()->id();
            $this->userService->updateMyProfile($userId, $request->validated());

            return response()->json([
                'message' => 'Perfil actualizado exitosamente.'
            ]);
        } catch (\InvalidOperationException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * POST /api/users/me/change-password
     * Cambia la contraseña del usuario actual
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        try {
            $userId = auth()->id();
            $this->userService->changePassword($userId, $request->validated());

            return response()->json([
                'message' => 'Contraseña actualizada exitosamente.'
            ]);
        } catch (\InvalidOperationException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    // =========================================================================
    // RUTAS DE ADMIN (Requieren rol Admin)
    // =========================================================================

    /**
     * GET /api/users
     * Lista todos los usuarios (Solo Admin)
     */
    public function index(): JsonResponse
    {
        try {
            $currentUserId = auth()->id();
            $users = $this->userService->getAllUsers($currentUserId);

            return response()->json(
                UserResource::collection($users)
            );
        } catch (\UnauthorizedAccessException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 403);
        }
    }

    /**
     * GET /api/users/{id}
     * Obtiene un usuario específico
     */
    public function show(string $id): JsonResponse
    {
        try {
            $user = $this->userService->getUserById($id);

            return response()->json(
                new UserResource($user)
            );
        } catch (NotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * GET /api/users/{id}/roles
     * Obtiene los roles de un usuario (Solo Admin)
     */
    public function getRoles(string $id): JsonResponse
    {
        try {
            $currentUserId = auth()->id();
            $roles = $this->userService->getUserRoles($currentUserId, $id);

            return response()->json([
                'roles' => $roles
            ]);
        } catch (NotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 404);
        } catch (\UnauthorizedAccessException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 403);
        }
    }

    /**
     * PUT /api/users/{id}/roles
     * Actualiza los roles de un usuario (Solo Admin)
     */
    public function updateRoles(ManageUserRolesRequest $request, string $id): JsonResponse
    {
        try {
            $currentUserId = auth()->id();
            $this->userService->updateUserRoles(
                $currentUserId,
                $id,
                $request->validated()['roles']
            );

            return response()->json([
                'message' => 'Roles actualizados exitosamente.'
            ]);
        } catch (NotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 404);
        } catch (\UnauthorizedAccessException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 403);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * DELETE /api/users/{id}
     * Elimina un usuario (Solo Admin)
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $currentUserId = auth()->id();
            $this->userService->deleteUser($currentUserId, $id);

            return response()->json(null, 204);
        } catch (\UnauthorizedAccessException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 403);
        } catch (\InvalidOperationException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }
}