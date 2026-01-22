<?php

namespace App\Services;

use App\Exceptions\NotFoundException;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Servicio de lógica de negocio para Tareas
 * Equivalente a TaskService.cs en .NET
 */
class TaskService
{
    public function __construct(
        private ProjectAuthorizationService $authService
    ) {}

    // =========================================================================
    // MÉTODOS CRUD
    // =========================================================================

    /**
     * Obtiene todas las tareas de un proyecto
     * Verifica que el usuario tenga acceso al proyecto
     */
    public function getAllTasks(int $userId, string $projectId): Collection
    {
        // Verificar acceso al proyecto
        $this->authService->validateProjectAccess($userId, $projectId);

        return Task::forProject($projectId)
            ->with('assignedUser')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Obtiene una tarea por ID
     * Verifica acceso al proyecto padre
     */
    public function getTaskById(int $userId, string $taskId): Task
    {
        $task = Task::with(['assignedUser', 'project'])->find($taskId);

        if (!$task) {
            throw new NotFoundException("Tarea con ID {$taskId} no encontrada.");
        }

        // Verificar acceso al proyecto padre
        $this->authService->validateProjectAccess($userId, $task->project_id);

        return $task;
    }

    /**
     * Crea una nueva tarea en un proyecto
     */
    public function createTask(int $userId, string $projectId, array $data): Task
    {
        // Verificar que el usuario puede gestionar tareas en el proyecto
        $this->authService->validateCanManageTasks($userId, $projectId);

        // Si hay un usuario asignado, verificar que sea miembro del proyecto
        if (!empty($data['assigned_to_id'])) {
            $this->validateAssignedUser($projectId, $data['assigned_to_id']);
        }

        $task = Task::create([
            'id' => Str::uuid(),
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? 'Pending',
            'priority' => $data['priority'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'project_id' => $projectId,
            'assigned_to_id' => $data['assigned_to_id'] ?? null,
        ]);

        return $task->load('assignedUser');
    }

    /**
     * Actualiza una tarea existente
     */
    public function updateTask(int $userId, string $taskId, array $data): void
    {
        $task = Task::findOrFail($taskId);

        // Verificar que el usuario puede gestionar tareas en el proyecto
        $this->authService->validateCanManageTasks($userId, $task->project_id);

        // Si hay un nuevo usuario asignado, verificar que sea miembro
        if (isset($data['assigned_to_id']) && $data['assigned_to_id'] !== null) {
            $this->validateAssignedUser($task->project_id, $data['assigned_to_id']);
        }

        $task->update([
            'title' => $data['title'] ?? $task->title,
            'description' => $data['description'] ?? $task->description,
            'status' => $data['status'] ?? $task->status,
            'priority' => $data['priority'] ?? $task->priority,
            'due_date' => $data['due_date'] ?? $task->due_date,
            'assigned_to_id' => $data['assigned_to_id'] ?? $task->assigned_to_id,
        ]);
    }

    /**
     * Elimina una tarea
     */
    public function deleteTask(int $userId, string $taskId): void
    {
        $task = Task::find($taskId);

        if (!$task) {
            // Idempotencia
            return;
        }

        // Verificar que el usuario puede gestionar tareas en el proyecto
        $this->authService->validateCanManageTasks($userId, $task->project_id);

        $task->delete();
    }

    // =========================================================================
    // MÉTODOS DE BÚSQUEDA Y FILTRADO
    // =========================================================================

    /**
     * Filtra tareas por estado
     */
    public function getTasksByStatus(int $userId, string $projectId, string $status): Collection
    {
        $this->authService->validateProjectAccess($userId, $projectId);

        return Task::forProject($projectId)
            ->where('status', $status)
            ->with('assignedUser')
            ->get();
    }

    /**
     * Filtra tareas por prioridad
     */
    public function getTasksByPriority(int $userId, string $projectId, string $priority): Collection
    {
        $this->authService->validateProjectAccess($userId, $projectId);

        return Task::forProject($projectId)
            ->byPriority($priority)
            ->with('assignedUser')
            ->get();
    }

    /**
     * Obtiene tareas asignadas a un usuario específico
     */
    public function getTasksAssignedTo(int $userId, string $projectId, int $assignedUserId): Collection
    {
        $this->authService->validateProjectAccess($userId, $projectId);

        return Task::forProject($projectId)
            ->assignedTo($assignedUserId)
            ->with('assignedUser')
            ->get();
    }

    /**
     * Obtiene tareas sin asignar
     */
    public function getUnassignedTasks(int $userId, string $projectId): Collection
    {
        $this->authService->validateProjectAccess($userId, $projectId);

        return Task::forProject($projectId)
            ->unassigned()
            ->get();
    }

    /**
     * Obtiene tareas vencidas
     */
    public function getOverdueTasks(int $userId, string $projectId): Collection
    {
        $this->authService->validateProjectAccess($userId, $projectId);

        return Task::forProject($projectId)
            ->overdue()
            ->with('assignedUser')
            ->get();
    }

    /**
     * Obtiene tareas próximas a vencer
     */
    public function getTasksDueSoon(int $userId, string $projectId, int $days = 7): Collection
    {
        $this->authService->validateProjectAccess($userId, $projectId);

        return Task::forProject($projectId)
            ->dueSoon($days)
            ->with('assignedUser')
            ->orderByDueDate()
            ->get();
    }

    /**
     * Busca tareas por título o descripción
     */
    public function searchTasks(int $userId, string $projectId, string $searchTerm): Collection
    {
        $this->authService->validateProjectAccess($userId, $projectId);

        return Task::forProject($projectId)
            ->search($searchTerm)
            ->with('assignedUser')
            ->get();
    }

    // =========================================================================
    // MÉTODOS DE ACCIONES RÁPIDAS
    // =========================================================================

    /**
     * Marca una tarea como completada
     */
    public function markAsCompleted(int $userId, string $taskId): void
    {
        $task = Task::findOrFail($taskId);
        $this->authService->validateCanManageTasks($userId, $task->project_id);

        $task->markAsCompleted();
    }

    /**
     * Marca una tarea como pendiente
     */
    public function markAsPending(int $userId, string $taskId): void
    {
        $task = Task::findOrFail($taskId);
        $this->authService->validateCanManageTasks($userId, $task->project_id);

        $task->markAsPending();
    }

    /**
     * Asigna una tarea a un usuario
     */
    public function assignTask(int $userId, string $taskId, int $assignedUserId): void
    {
        $task = Task::findOrFail($taskId);
        $this->authService->validateCanManageTasks($userId, $task->project_id);

        // Verificar que el usuario asignado es miembro del proyecto
        $this->validateAssignedUser($task->project_id, $assignedUserId);

        $task->assignTo($assignedUserId);
    }

    /**
     * Desasigna una tarea
     */
    public function unassignTask(int $userId, string $taskId): void
    {
        $task = Task::findOrFail($taskId);
        $this->authService->validateCanManageTasks($userId, $task->project_id);

        $task->unassign();
    }

    // =========================================================================
    // MÉTODOS DE ESTADÍSTICAS
    // =========================================================================

    /**
     * Obtiene estadísticas de tareas de un proyecto
     */
    public function getProjectTaskStatistics(int $userId, string $projectId): array
    {
        $this->authService->validateProjectAccess($userId, $projectId);

        return [
            'total' => Task::forProject($projectId)->count(),
            'pending' => Task::forProject($projectId)->pending()->count(),
            'in_progress' => Task::forProject($projectId)->inProgress()->count(),
            'completed' => Task::forProject($projectId)->completed()->count(),
            'high_priority' => Task::forProject($projectId)->highPriority()->count(),
            'unassigned' => Task::forProject($projectId)->unassigned()->count(),
            'overdue' => Task::forProject($projectId)->overdue()->count(),
        ];
    }

    /**
     * Obtiene estadísticas de tareas del usuario (todas sus tareas asignadas)
     */
    public function getUserTaskStatistics(int $userId): array
    {
        return [
            'total_assigned' => Task::assignedTo($userId)->count(),
            'pending' => Task::assignedTo($userId)->pending()->count(),
            'in_progress' => Task::assignedTo($userId)->inProgress()->count(),
            'completed' => Task::assignedTo($userId)->completed()->count(),
            'overdue' => Task::assignedTo($userId)->overdue()->count(),
            'due_this_week' => Task::assignedTo($userId)->dueSoon(7)->count(),
        ];
    }

    // =========================================================================
    // MÉTODOS DE VALIDACIÓN PRIVADOS
    // =========================================================================

    /**
     * Valida que el usuario asignado es miembro del proyecto
     */
    private function validateAssignedUser(string $projectId, int $assignedUserId): void
    {
        $isMember = $this->authService->isProjectMember($assignedUserId, $projectId);
        $isOwner = $this->authService->isProjectOwner($assignedUserId, $projectId);

        if (!$isMember && !$isOwner) {
            throw new \InvalidArgumentException(
                "El usuario con ID {$assignedUserId} no es miembro del proyecto."
            );
        }
    }
}