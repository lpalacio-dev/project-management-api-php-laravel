<?php

namespace App\Services;

use App\Exceptions\NotFoundException;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Servicio de lógica de negocio para Miembros de Proyectos
 * Equivalente a ProjectMemberService.cs en .NET
 */
class ProjectMemberService
{
    public function __construct(
        private ProjectAuthorizationService $authService
    ) {}

    // =========================================================================
    // MÉTODOS DE CONSULTA
    // =========================================================================

    /**
     * Obtiene todos los miembros de un proyecto
     * Requiere que el usuario actual tenga acceso al proyecto
     */
    public function getProjectMembers(int $userId, string $projectId): Collection
    {
        // Validar acceso al proyecto
        $this->authService->validateProjectAccess($userId, $projectId);

        return ProjectMember::forProject($projectId)
            ->with('user')
            ->orderByJoinedDate()
            ->get();
    }

    /**
     * Obtiene un miembro específico de un proyecto
     */
    public function getProjectMember(int $userId, string $projectId, int $memberId): ProjectMember
    {
        // Validar acceso al proyecto
        $this->authService->validateProjectAccess($userId, $projectId);

        $member = ProjectMember::findByCompositeKey($projectId, $memberId);

        if (!$member) {
            throw new NotFoundException(
                "Usuario {$memberId} no es miembro del proyecto {$projectId}."
            );
        }

        return $member->load('user');
    }

    // =========================================================================
    // MÉTODOS DE GESTIÓN DE MIEMBROS
    // =========================================================================

    /**
     * Agrega un nuevo miembro al proyecto
     * Solo el Owner o Admin del proyecto puede agregar miembros
     */
    public function addProjectMember(int $userId, string $projectId, array $data): ProjectMember
    {
        // Validar que el usuario puede gestionar miembros
        $this->authService->validateCanManageMembers($userId, $projectId);

        // Buscar el usuario a agregar (por ID o username)
        $userToAdd = $this->findUserByIdentifier($data['user_identifier']);

        if (!$userToAdd) {
            throw new NotFoundException(
                "Usuario '{$data['user_identifier']}' no encontrado."
            );
        }

        // Verificar que el usuario no sea ya el Owner
        $project = Project::findOrFail($projectId);
        if ($project->owner_id === $userToAdd->id) {
            throw new \InvalidOperationException(
                'El Owner del proyecto ya es miembro automáticamente.'
            );
        }

        // Verificar que el usuario no sea ya miembro
        if (ProjectMember::existsByCompositeKey($projectId, $userToAdd->id)) {
            throw new \InvalidOperationException(
                "El usuario '{$userToAdd->name}' ya es miembro de este proyecto."
            );
        }

        // Validar el rol
        $validRoles = ['Member', 'Admin'];
        $role = $data['role'] ?? 'Member';

        if (!in_array($role, $validRoles)) {
            throw new \InvalidArgumentException(
                "Rol '{$role}' no válido. Roles permitidos: " . implode(', ', $validRoles)
            );
        }

        // Crear el nuevo miembro
        $member = ProjectMember::create([
            'project_id' => $projectId,
            'user_id' => $userToAdd->id,
            'role' => $role,
            'joined_date' => now(),
        ]);

        return $member->load('user');
    }

    /**
     * Actualiza el rol de un miembro existente
     * Solo el Owner o Admin del proyecto puede actualizar roles
     */
    public function updateProjectMemberRole(
        int $userId,
        string $projectId,
        int $memberId,
        array $data
    ): void {
        // Validar que el usuario puede gestionar miembros
        $this->authService->validateCanManageMembers($userId, $projectId);

        // Buscar el miembro
        $member = ProjectMember::findByCompositeKey($projectId, $memberId);

        if (!$member) {
            throw new NotFoundException(
                "Usuario {$memberId} no es miembro del proyecto."
            );
        }

        // Validar el nuevo rol
        $validRoles = ['Member', 'Admin'];
        $newRole = $data['role'];

        if (!in_array($newRole, $validRoles)) {
            throw new \InvalidArgumentException(
                "Rol '{$newRole}' no válido. Roles permitidos: " . implode(', ', $validRoles)
            );
        }

        // No permitir que el Owner sea degradado desde ProjectMember
        $project = Project::findOrFail($projectId);
        if ($project->owner_id === $memberId) {
            throw new \InvalidOperationException(
                'No se puede cambiar el rol del Owner del proyecto.'
            );
        }

        // Actualizar el rol
        $member->role = $newRole;
        $member->save();
    }

    /**
     * Elimina un miembro del proyecto
     * Solo el Owner o Admin del proyecto puede eliminar miembros
     * El Owner no puede ser eliminado
     */
    public function removeProjectMember(int $userId, string $projectId, int $memberId): void
    {
        // Validar que el usuario puede gestionar miembros
        $this->authService->validateCanManageMembers($userId, $projectId);

        // Buscar el miembro
        $member = ProjectMember::findByCompositeKey($projectId, $memberId);

        if (!$member) {
            // Idempotencia: no hacer nada si no existe
            return;
        }

        // Verificar que no sea el Owner
        $project = Project::findOrFail($projectId);
        if ($project->owner_id === $memberId) {
            throw new \InvalidOperationException(
                'No se puede eliminar al Owner del proyecto.'
            );
        }

        // Eliminar el miembro
        $member->where('project_id', $projectId)
                ->where('user_id', $memberId)
                ->delete();
    }

    /**
     * Permite que el usuario actual abandone un proyecto
     * El Owner no puede abandonar su propio proyecto
     */
    public function leaveProject(int $userId, string $projectId): void
    {
        // Validar que el proyecto existe
        $project = Project::find($projectId);
        if (!$project) {
            throw new NotFoundException("Proyecto con ID {$projectId} no encontrado.");
        }

        // El Owner no puede abandonar su propio proyecto
        if ($project->owner_id === $userId) {
            throw new \InvalidOperationException(
                'El Owner no puede abandonar su propio proyecto. ' .
                'Debe transferir la propiedad o eliminar el proyecto.'
            );
        }

        // Buscar la membresía
        $member = ProjectMember::findByCompositeKey($projectId, $userId);

        if (!$member) {
            throw new NotFoundException('No eres miembro de este proyecto.');
        }

        // Eliminar la membresía
        $member->delete();
    }

    // =========================================================================
    // MÉTODOS DE BÚSQUEDA Y FILTRADO
    // =========================================================================

    /**
     * Obtiene miembros con un rol específico
     */
    public function getMembersByRole(int $userId, string $projectId, string $role): Collection
    {
        $this->authService->validateProjectAccess($userId, $projectId);

        return ProjectMember::forProject($projectId)
            ->withRole($role)
            ->with('user')
            ->get();
    }

    /**
     * Obtiene todos los admins del proyecto
     */
    public function getProjectAdmins(int $userId, string $projectId): Collection
    {
        $this->authService->validateProjectAccess($userId, $projectId);

        return ProjectMember::forProject($projectId)
            ->admins()
            ->with('user')
            ->get();
    }

    /**
     * Obtiene miembros que se unieron recientemente
     */
    public function getRecentMembers(int $userId, string $projectId, int $days = 30): Collection
    {
        $this->authService->validateProjectAccess($userId, $projectId);

        return ProjectMember::forProject($projectId)
            ->recentlyJoined($days)
            ->with('user')
            ->get();
    }

    // =========================================================================
    // MÉTODOS DE ESTADÍSTICAS
    // =========================================================================

    /**
     * Obtiene estadísticas de miembros de un proyecto
     */
    public function getProjectMemberStatistics(int $userId, string $projectId): array
    {
        $this->authService->validateProjectAccess($userId, $projectId);

        return [
            'total_members' => ProjectMember::forProject($projectId)->count() + 1, // +1 owner
            'admins' => ProjectMember::forProject($projectId)->admins()->count(),
            'regular_members' => ProjectMember::forProject($projectId)->regularMembers()->count(),
            'recent_joins' => ProjectMember::forProject($projectId)->recentlyJoined(30)->count(),
        ];
    }

    // =========================================================================
    // MÉTODOS HELPER PRIVADOS
    // =========================================================================

    /**
     * Busca un usuario por ID o username
     */
    private function findUserByIdentifier(string $identifier): ?User
    {
        // Intentar por ID primero (si es numérico)
        if (is_numeric($identifier)) {
            $user = User::find($identifier);
            if ($user) {
                return $user;
            }
        }

        // Intentar por username
        return User::where('name', $identifier)->first();
    }
}