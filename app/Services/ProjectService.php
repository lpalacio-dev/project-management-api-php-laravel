<?php

namespace App\Services;

use App\Exceptions\NotFoundException;
use App\Models\Project;
use App\Models\ProjectMember;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Servicio de lógica de negocio para Proyectos
 * Equivalente a ProjectService.cs en .NET
 */
class ProjectService
{
    public function __construct(
        private ProjectAuthorizationService $authService
    ) {}

    // =========================================================================
    // MÉTODOS CRUD
    // =========================================================================

    /**
     * Obtiene todos los proyectos del usuario
     * Filtra por acceso (owner o miembro)
     */
    public function getAllProjects(int $userId): Collection
    {
        $isAdmin = $this->authService->isGlobalAdmin($userId);

        $query = Project::with(['owner', 'projectMembers.user']);

        if (!$isAdmin) {
            // Filtrar solo proyectos donde es Owner o Miembro
            $query->where(function ($q) use ($userId) {
                $q->where('owner_id', $userId)
                  ->orWhereHas('projectMembers', function ($subQ) use ($userId) {
                      $subQ->where('user_id', $userId);
                  });
            });
        }

        return $query->orderBy('creation_date', 'desc')->get();
    }

    /**
     * Obtiene un proyecto por ID
     * Valida acceso del usuario
     */
    public function getProjectById(int $userId, string $projectId): Project
    {
        // Validar acceso
        $this->authService->validateProjectAccess($userId, $projectId);

        $project = Project::with(['owner', 'projectMembers.user'])
            ->find($projectId);

        if (!$project) {
            throw new NotFoundException("Proyecto con ID {$projectId} no encontrado.");
        }

        return $project;
    }

    /**
     * Crea un nuevo proyecto
     * Asigna automáticamente el owner_id y agrega al owner como miembro
     */
    public function createProject(int $userId, array $data): Project
    {
        return DB::transaction(function () use ($userId, $data) {
            // Crear proyecto
            $project = Project::create([
                'id' => Str::uuid(),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'OnHold',
                'owner_id' => $userId,
                'creation_date' => now(),
            ]);

            // Auto-agregar Owner como miembro
            ProjectMember::create([
                'project_id' => $project->id,
                'user_id' => $userId,
                'role' => 'Owner',
                'joined_date' => now(),
            ]);

            // Recargar con relaciones
            return $project->load(['owner', 'projectMembers.user']);
        });
    }

    /**
     * Actualiza un proyecto existente
     * Solo Owner o Admin global pueden actualizar
     */
    public function updateProject(int $userId, string $projectId, array $data): void
    {
        // Validar permiso
        $this->authService->validateCanModifyProject($userId, $projectId);

        $project = Project::findOrFail($projectId);

        $project->update([
            'name' => $data['name'] ?? $project->name,
            'description' => $data['description'] ?? $project->description,
            'status' => $data['status'] ?? $project->status,
        ]);
    }

    /**
     * Elimina un proyecto
     * Solo Owner o Admin global pueden eliminar
     */
    public function deleteProject(int $userId, string $projectId): void
    {
        $project = Project::find($projectId);

        if (!$project) {
            // Idempotencia: no hacer nada si no existe
            return;
        }

        // Validar permiso
        $this->authService->validateCanDeleteProject($userId, $projectId);

        // Eliminar proyecto (cascade eliminará tareas y membresías)
        $project->delete();
    }

    // =========================================================================
    // MÉTODOS DE BÚSQUEDA Y FILTRADO
    // =========================================================================

    /**
     * Busca proyectos por nombre o descripción
     */
    public function searchProjects(int $userId, string $searchTerm): Collection
    {
        $isAdmin = $this->authService->isGlobalAdmin($userId);

        $query = Project::search($searchTerm);

        if (!$isAdmin) {
            $query->forUser($userId);
        }

        return $query->with(['owner', 'projectMembers'])->get();
    }

    /**
     * Filtra proyectos por estado
     */
    public function getProjectsByStatus(int $userId, string $status): Collection
    {
        $isAdmin = $this->authService->isGlobalAdmin($userId);

        $query = Project::where('status', $status);

        if (!$isAdmin) {
            $query->forUser($userId);
        }

        return $query->with(['owner', 'projectMembers'])->get();
    }

    /**
     * Obtiene proyectos donde el usuario es Owner
     */
    public function getOwnedProjects(int $userId): Collection
    {
        return Project::ownedBy($userId)
            ->with(['owner', 'projectMembers'])
            ->orderBy('creation_date', 'desc')
            ->get();
    }

    /**
     * Obtiene proyectos donde el usuario es miembro (no owner)
     */
    public function getMemberProjects(int $userId): Collection
    {
        return Project::whereHas('projectMembers', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->where('owner_id', '!=', $userId)
            ->with(['owner', 'projectMembers'])
            ->orderBy('creation_date', 'desc')
            ->get();
    }

    // =========================================================================
    // MÉTODOS DE ESTADÍSTICAS
    // =========================================================================

    /**
     * Obtiene estadísticas de un proyecto
     */
    public function getProjectStatistics(int $userId, string $projectId): array
    {
        // Validar acceso
        $this->authService->validateProjectAccess($userId, $projectId);

        $project = Project::findOrFail($projectId);

        return $project->getStatistics();
    }

    /**
     * Obtiene estadísticas globales del usuario
     */
    public function getUserProjectStatistics(int $userId): array
    {
        return [
            'total_projects' => Project::forUser($userId)->count(),
            'owned_projects' => Project::ownedBy($userId)->count(),
            'member_projects' => Project::whereHas('projectMembers', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })->where('owner_id', '!=', $userId)->count(),
            'active_projects' => Project::forUser($userId)->active()->count(),
            'completed_projects' => Project::forUser($userId)->completed()->count(),
            'on_hold_projects' => Project::forUser($userId)->onHold()->count(),
        ];
    }

    // =========================================================================
    // MÉTODOS DE VALIDACIÓN
    // =========================================================================

    /**
     * Verifica si el proyecto existe
     */
    public function projectExists(string $projectId): bool
    {
        return Project::where('id', $projectId)->exists();
    }

    /**
     * Valida que el nombre del proyecto no esté duplicado para el usuario
     */
    public function validateUniqueProjectName(int $userId, string $name, ?string $excludeProjectId = null): bool
    {
        $query = Project::where('owner_id', $userId)
            ->where('name', $name);

        if ($excludeProjectId) {
            $query->where('id', '!=', $excludeProjectId);
        }

        return !$query->exists();
    }
}