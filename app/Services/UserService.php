<?php

namespace App\Services;

use App\Exceptions\NotFoundException;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;

/**
 * Servicio de lógica de negocio para Usuarios
 * Equivalente a UserService.cs en .NET
 */
class UserService
{
    public function __construct(
        private ProjectAuthorizationService $authService
    ) {}

    // =========================================================================
    // BÚSQUEDA Y LISTADO DE USUARIOS
    // =========================================================================

    /**
     * Busca usuarios por nombre de usuario o email
     * Disponible para todos los usuarios autenticados
     */
    public function searchUsers(string $searchTerm): Collection
    {
        if (strlen($searchTerm) < 2) {
            return collect();
        }

        return User::where('name', 'ILIKE', "%{$searchTerm}%")
            ->orWhere('email', 'ILIKE', "%{$searchTerm}%")
            ->limit(20)
            ->get(['id', 'name', 'email', 'registration_date']);
    }

    /**
     * Obtiene todos los usuarios del sistema
     * Solo disponible para Admin
     */
    public function getAllUsers(int $currentUserId): Collection
    {
        // Verificar que el usuario actual es Admin
        if (!$this->authService->isGlobalAdmin($currentUserId)) {
            throw new \UnauthorizedAccessException(
                'Solo los administradores pueden ver todos los usuarios.'
            );
        }

        return User::with('roles')->get();
    }

    /**
     * Obtiene información pública de un usuario específico
     * Disponible para todos los usuarios autenticados
     */
    public function getUserById(string $userId): User
    {
        $user = User::with('roles')->find($userId);

        if (!$user) {
            throw new NotFoundException("Usuario con ID {$userId} no encontrado.");
        }

        return $user;
    }

    // =========================================================================
    // PERFIL PROPIO
    // =========================================================================

    /**
     * Obtiene el perfil completo del usuario actual
     * Incluye información privada y estadísticas
     */
    public function getMyProfile(int $userId): array
    {
        $user = User::with('roles')->findOrFail($userId);

        // Obtener estadísticas
        $ownedProjectsCount = $user->ownedProjects()->count();
        $memberProjectsCount = $user->projectMemberships()->count();
        $assignedTasksCount = $user->assignedTasks()->count();

        return [
            'id' => $user->id,
            'username' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->email_verified_at !== null,
            'phone_number' => $user->phone_number,
            'phone_verified' => $user->phone_number_verified_at !== null,
            'registration_date' => $user->registration_date,
            'roles' => $user->getRoleNames(),
            'statistics' => [
                'owned_projects_count' => $ownedProjectsCount,
                'member_projects_count' => $memberProjectsCount,
                'assigned_tasks_count' => $assignedTasksCount,
            ],
        ];
    }

    /**
     * Actualiza el perfil del usuario actual
     * Solo puede actualizar su propia información
     */
    public function updateMyProfile(int $userId, array $data): void
    {
        $user = User::findOrFail($userId);

        // Actualizar email si se proporciona
        if (!empty($data['email']) && $data['email'] !== $user->email) {
            // Verificar que el email no esté en uso
            $existingUser = User::where('email', $data['email'])->first();
            if ($existingUser && $existingUser->id !== $userId) {
                throw new \InvalidOperationException(
                    'El email ya está en uso por otro usuario.'
                );
            }

            $user->email = $data['email'];
            $user->email_verified_at = null; // Requerir re-verificación
        }

        // Actualizar teléfono si se proporciona
        if (isset($data['phone_number'])) {
            $user->phone_number = !empty($data['phone_number']) ? $data['phone_number'] : null;
            if ($user->phone_number) {
                $user->phone_number_verified_at = null; // Requerir re-verificación
            }
        }

        $user->save();
    }

    /**
     * Cambia la contraseña del usuario actual
     * Requiere la contraseña actual para validación
     */
    public function changePassword(int $userId, array $data): void
    {
        $user = User::findOrFail($userId);

        // Verificar contraseña actual
        if (!Hash::check($data['current_password'], $user->password)) {
            throw new \InvalidOperationException(
                'La contraseña actual es incorrecta.'
            );
        }

        // Actualizar contraseña
        $user->password = Hash::make($data['new_password']);
        $user->save();
    }

    // =========================================================================
    // GESTIÓN DE ROLES (SOLO ADMIN)
    // =========================================================================

    /**
     * Obtiene los roles de un usuario específico
     * Solo disponible para Admin
     */
    public function getUserRoles(int $currentUserId, string $userId): array
    {
        // Verificar que el usuario actual es Admin
        if (!$this->authService->isGlobalAdmin($currentUserId)) {
            throw new \UnauthorizedAccessException(
                'Solo los administradores pueden ver roles de usuarios.'
            );
        }

        $user = User::findOrFail($userId);
        return $user->getRoleNames()->toArray();
    }

    /**
     * Actualiza los roles de un usuario
     * Solo disponible para Admin
     */
    public function updateUserRoles(int $currentUserId, string $userId, array $roles): void
    {
        // Verificar que el usuario actual es Admin
        if (!$this->authService->isGlobalAdmin($currentUserId)) {
            throw new \UnauthorizedAccessException(
                'Solo los administradores pueden gestionar roles.'
            );
        }

        $user = User::findOrFail($userId);

        // Validar que los roles proporcionados existen
        $validRoles = ['Admin', 'User'];
        $invalidRoles = array_diff($roles, $validRoles);

        if (!empty($invalidRoles)) {
            throw new \InvalidArgumentException(
                'Roles inválidos: ' . implode(', ', $invalidRoles) .
                '. Roles válidos: ' . implode(', ', $validRoles)
            );
        }

        // Asegurar que siempre tenga el rol "User"
        if (!in_array('User', $roles)) {
            $roles[] = 'User';
        }

        // Sincronizar roles (elimina los antiguos y asigna los nuevos)
        $user->syncRoles($roles);
    }

    /**
     * Elimina un usuario del sistema
     * Solo disponible para Admin
     */
    public function deleteUser(int $currentUserId, string $userId): void
    {
        // Verificar que el usuario actual es Admin
        if (!$this->authService->isGlobalAdmin($currentUserId)) {
            throw new \UnauthorizedAccessException(
                'Solo los administradores pueden eliminar usuarios.'
            );
        }

        // No puede eliminarse a sí mismo
        if ($userId == $currentUserId) {
            throw new \InvalidOperationException(
                'No puedes eliminar tu propia cuenta.'
            );
        }

        $user = User::find($userId);

        if (!$user) {
            // Idempotencia
            return;
        }

        // Verificar si el usuario es propietario de proyectos
        $ownedProjectsCount = $user->ownedProjects()->count();

        if ($ownedProjectsCount > 0) {
            throw new \InvalidOperationException(
                "No se puede eliminar el usuario porque es propietario de {$ownedProjectsCount} proyecto(s). " .
                'Transfiere la propiedad primero.'
            );
        }

        // Eliminar membresías del usuario
        $user->projectMemberships()->delete();

        // Desasignar tareas
        $user->assignedTasks()->update(['assigned_to_id' => null]);

        // Eliminar usuario
        $user->delete();
    }

    // =========================================================================
    // MÉTODOS DE ESTADÍSTICAS
    // =========================================================================

    /**
     * Obtiene estadísticas globales de usuarios
     * Solo para Admin
     */
    public function getUserStatistics(int $currentUserId): array
    {
        if (!$this->authService->isGlobalAdmin($currentUserId)) {
            throw new \UnauthorizedAccessException(
                'Solo los administradores pueden ver estadísticas globales.'
            );
        }

        return [
            'total_users' => User::count(),
            'users_this_month' => User::where('registration_date', '>=', now()->startOfMonth())->count(),
            'users_this_week' => User::where('registration_date', '>=', now()->startOfWeek())->count(),
            'admin_users' => User::role('Admin')->count(),
            'verified_emails' => User::whereNotNull('email_verified_at')->count(),
        ];
    }

    // =========================================================================
    // MÉTODOS DE VALIDACIÓN
    // =========================================================================

    /**
     * Verifica si un username está disponible
     */
    public function isUsernameAvailable(string $username, ?int $excludeUserId = null): bool
    {
        $query = User::where('name', $username);

        if ($excludeUserId) {
            $query->where('id', '!=', $excludeUserId);
        }

        return !$query->exists();
    }

    /**
     * Verifica si un email está disponible
     */
    public function isEmailAvailable(string $email, ?int $excludeUserId = null): bool
    {
        $query = User::where('email', $email);

        if ($excludeUserId) {
            $query->where('id', '!=', $excludeUserId);
        }

        return !$query->exists();
    }
}