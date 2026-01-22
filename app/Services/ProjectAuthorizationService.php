<?php

namespace App\Services;

use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;

/**
 * Servicio centralizado para manejar la lógica de autorización de proyectos
 * Equivalente a ProjectAuthorizationService.cs en .NET
 */
class ProjectAuthorizationService
{
    // =========================================================================
    // MÉTODOS DE VERIFICACIÓN DE ROLES
    // =========================================================================

    /**
     * Obtiene el rol del usuario en un proyecto
     * Retorna null si el usuario no es miembro
     */
    public function getUserRoleInProject(int $userId, string $projectId): ?string
    {
        $project = Project::find($projectId);

        if (!$project) {
            return null;
        }

        // Si es el Owner
        if ($project->owner_id === $userId) {
            return 'Owner';
        }

        // Buscar en ProjectMembers
        $member = ProjectMember::where('project_id', $projectId)
            ->where('user_id', $userId)
            ->first();

        return $member?->role;
    }

    /**
     * Verifica si el usuario es Owner del proyecto
     */
    public function isProjectOwner(int $userId, string $projectId): bool
    {
        $project = Project::find($projectId);
        return $project && $project->owner_id === $userId;
    }

    /**
     * Verifica si el usuario es Admin del proyecto
     */
    public function isProjectAdmin(int $userId, string $projectId): bool
    {
        return ProjectMember::where('project_id', $projectId)
            ->where('user_id', $userId)
            ->where('role', 'Admin')
            ->exists();
    }

    /**
     * Verifica si el usuario es miembro del proyecto
     */
    public function isProjectMember(int $userId, string $projectId): bool
    {
        return ProjectMember::where('project_id', $projectId)
            ->where('user_id', $userId)
            ->exists();
    }

    /**
     * Verifica si el usuario es Admin global
     */
    public function isGlobalAdmin(int $userId): bool
    {
        $user = User::find($userId);
        return $user && $user->hasRole('Admin');
    }

    // =========================================================================
    // MÉTODOS DE VALIDACIÓN DE PERMISOS
    // =========================================================================

    /**
     * Verifica si puede ver el proyecto
     * Acceso: Owner, Admin, Member o Admin Global
     */
    public function canViewProject(int $userId, string $projectId): bool
    {
        // Admin global puede ver todo
        if ($this->isGlobalAdmin($userId)) {
            return true;
        }

        // Owner puede ver su proyecto
        if ($this->isProjectOwner($userId, $projectId)) {
            return true;
        }

        // Cualquier miembro puede ver el proyecto
        return $this->isProjectMember($userId, $projectId);
    }

    /**
     * Verifica si puede modificar el proyecto
     * Acceso: Owner o Admin Global
     */
    public function canModifyProject(int $userId, string $projectId): bool
    {
        // Solo Owner o Admin global pueden modificar detalles del proyecto
        if ($this->isGlobalAdmin($userId)) {
            return true;
        }

        return $this->isProjectOwner($userId, $projectId);
    }

    /**
     * Verifica si puede eliminar el proyecto
     * Acceso: Owner o Admin Global
     */
    public function canDeleteProject(int $userId, string $projectId): bool
    {
        // Solo Owner o Admin global pueden eliminar el proyecto
        if ($this->isGlobalAdmin($userId)) {
            return true;
        }

        return $this->isProjectOwner($userId, $projectId);
    }

    /**
     * Verifica si puede gestionar miembros
     * Acceso: Owner, Admin del proyecto, o Admin Global
     */
    public function canManageMembers(int $userId, string $projectId): bool
    {
        // Admin global puede gestionar miembros
        if ($this->isGlobalAdmin($userId)) {
            return true;
        }

        // Owner puede gestionar miembros
        if ($this->isProjectOwner($userId, $projectId)) {
            return true;
        }

        // Admin del proyecto puede gestionar miembros
        return $this->isProjectAdmin($userId, $projectId);
    }

    /**
     * Verifica si puede gestionar tareas
     * Acceso: Owner, Admin, Member o Admin Global
     */
    public function canManageTasks(int $userId, string $projectId): bool
    {
        // Admin global puede gestionar tareas
        if ($this->isGlobalAdmin($userId)) {
            return true;
        }

        // Owner puede gestionar tareas
        if ($this->isProjectOwner($userId, $projectId)) {
            return true;
        }

        // Admin del proyecto puede gestionar tareas
        if ($this->isProjectAdmin($userId, $projectId)) {
            return true;
        }

        // Member puede gestionar tareas
        return $this->isProjectMember($userId, $projectId);
    }

    // =========================================================================
    // MÉTODOS DE VALIDACIÓN CON EXCEPCIONES
    // =========================================================================

    /**
     * Valida acceso al proyecto o lanza UnauthorizedAccessException
     * Uso: $this->authService->validateProjectAccess($userId, $projectId);
     */
    public function validateProjectAccess(int $userId, string $projectId): void
    {
        // Verificar que el proyecto existe
        $project = Project::find($projectId);
        if (!$project) {
            throw new NotFoundException("Proyecto con ID {$projectId} no encontrado.");
        }

        // Verificar acceso
        if (!$this->canViewProject($userId, $projectId)) {
            throw new UnauthorizedException(
                'No tienes permiso para acceder a este proyecto. ' .
                'Debes ser Owner, Miembro o Administrador global.'
            );
        }
    }

    /**
     * Valida permiso para modificar proyecto o lanza UnauthorizedException
     */
    public function validateCanModifyProject(int $userId, string $projectId): void
    {
        // Verificar que el proyecto existe
        $project = Project::find($projectId);
        if (!$project) {
            throw new NotFoundException("Proyecto con ID {$projectId} no encontrado.");
        }

        // Verificar permiso
        if (!$this->canModifyProject($userId, $projectId)) {
            throw new UnauthorizedException(
                'No tienes permiso para modificar este proyecto. ' .
                'Solo el Owner o un Administrador global pueden modificar el proyecto.'
            );
        }
    }

    /**
     * Valida permiso para eliminar proyecto
     */
    public function validateCanDeleteProject(int $userId, string $projectId): void
    {
        // Verificar que el proyecto existe
        $project = Project::find($projectId);
        if (!$project) {
            throw new NotFoundException("Proyecto con ID {$projectId} no encontrado.");
        }

        // Verificar permiso
        if (!$this->canDeleteProject($userId, $projectId)) {
            throw new UnauthorizedException(
                'No tienes permiso para eliminar este proyecto. ' .
                'Solo el Owner o un Administrador global pueden eliminar el proyecto.'
            );
        }
    }

    /**
     * Valida permiso para gestionar miembros o lanza UnauthorizedException
     */
    public function validateCanManageMembers(int $userId, string $projectId): void
    {
        // Verificar que el proyecto existe
        $project = Project::find($projectId);
        if (!$project) {
            throw new NotFoundException("Proyecto con ID {$projectId} no encontrado.");
        }

        // Verificar permiso
        if (!$this->canManageMembers($userId, $projectId)) {
            throw new UnauthorizedException(
                'No tienes permiso para gestionar miembros de este proyecto. ' .
                'Solo el Owner, Admins del proyecto o Administradores globales pueden gestionar miembros.'
            );
        }
    }

    /**
     * Valida permiso para gestionar tareas o lanza UnauthorizedException
     */
    public function validateCanManageTasks(int $userId, string $projectId): void
    {
        // Verificar que el proyecto existe
        $project = Project::find($projectId);
        if (!$project) {
            throw new NotFoundException("Proyecto con ID {$projectId} no encontrado.");
        }

        // Verificar permiso
        if (!$this->canManageTasks($userId, $projectId)) {
            throw new UnauthorizedException(
                'No tienes permiso para gestionar tareas en este proyecto. ' .
                'Debes ser Owner, Admin, Miembro o Administrador global.'
            );
        }
    }
}