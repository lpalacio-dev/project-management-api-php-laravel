<?php

namespace App\Http\Controllers;

use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Http\Requests\Task\CreateTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controller para gestión de Tareas
 * Equivalente a TaskController.cs en .NET
 */
class TaskController extends Controller
{
    public function __construct(
        private TaskService $taskService
    ) {
        
    }

    /**
     * GET /api/projects/{projectId}/tasks
     * Lista todas las tareas de un proyecto
     */
    public function index(string $projectId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $tasks = $this->taskService->getAllTasks($userId, $projectId);

            return response()->json(
                TaskResource::collection($tasks)
            );
        } catch (NotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 404);
        } catch (UnauthorizedException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 403);
        }
    }

    /**
     * GET /api/projects/{projectId}/tasks/{taskId}
     * Obtiene una tarea específica
     */
    public function show(string $projectId, string $taskId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $task = $this->taskService->getTaskById($userId, $taskId);

            return response()->json(
                new TaskResource($task)
            );
        } catch (NotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 404);
        } catch (UnauthorizedException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 403);
        }
    }

    /**
     * POST /api/projects/{projectId}/tasks
     * Crea una nueva tarea
     */
    public function store(CreateTaskRequest $request, string $projectId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $task = $this->taskService->createTask(
                $userId,
                $projectId,
                $request->validated()
            );

            return response()->json(
                new TaskResource($task),
                201
            );
        } catch (NotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 404);
        } catch (UnauthorizedException $e) {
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
     * PUT /api/projects/{projectId}/tasks/{taskId}
     * Actualiza una tarea
     */
    public function update(UpdateTaskRequest $request, string $projectId, string $taskId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $this->taskService->updateTask(
                $userId,
                $taskId,
                $request->validated()
            );

            return response()->json(null, 204);
        } catch (NotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 404);
        } catch (UnauthorizedException $e) {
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
     * DELETE /api/projects/{projectId}/tasks/{taskId}
     * Elimina una tarea
     */
    public function destroy(string $projectId, string $taskId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $this->taskService->deleteTask($userId, $taskId);

            return response()->json(null, 204);
        } catch (UnauthorizedException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 403);
        }
    }

    /**
     * PATCH /api/tasks/{taskId}/complete
     * Marca una tarea como completada
     */
    public function complete(string $taskId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $this->taskService->markAsCompleted($userId, $taskId);

            return response()->json([
                'message' => 'Tarea marcada como completada.'
            ]);
        } catch (NotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 404);
        } catch (UnauthorizedException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 403);
        }
    }

    /**
     * PATCH /api/tasks/{taskId}/pending
     * Marca una tarea como pendiente
     */
    public function markAsPending(string $taskId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $this->taskService->markAsPending($userId, $taskId);

            return response()->json([
                'message' => 'Tarea marcada como pendiente.'
            ]);
        } catch (NotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 404);
        } catch (UnauthorizedException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 403);
        }
    }

    /**
     * GET /api/projects/{projectId}/tasks/statistics
     * Obtiene estadísticas de tareas del proyecto
     */
    public function statistics(string $projectId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $stats = $this->taskService->getProjectTaskStatistics($userId, $projectId);

            return response()->json($stats);
        } catch (UnauthorizedException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 403);
        }
    }
}