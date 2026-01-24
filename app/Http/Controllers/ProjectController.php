<?php

namespace App\Http\Controllers;

use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Http\Requests\Project\CreateProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Services\ProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controller para gestión de Proyectos
 * Equivalente a ProjectController.cs en .NET
 */
class ProjectController extends Controller
{
    public function __construct(
        private ProjectService $projectService
    ) {
        
    }

    /**
     * GET /api/projects
     * Lista todos los proyectos del usuario
     */
    public function index(): JsonResponse
    {
        $userId = auth()->id();
        $projects = $this->projectService->getAllProjects($userId);

        return response()->json(
            ProjectResource::collection($projects)
        );
    }

    /**
     * GET /api/projects/{id}
     * Obtiene un proyecto específico
     */
    public function show(string $id): JsonResponse
    {
        try {
            $userId = auth()->id();
            $project = $this->projectService->getProjectById($userId, $id);

            return response()->json(
                new ProjectResource($project)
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
     * POST /api/projects
     * Crea un nuevo proyecto
     */
    public function store(CreateProjectRequest $request): JsonResponse
    {
        $userId = auth()->id();
        $project = $this->projectService->createProject(
            $userId,
            $request->validated()
        );

        return response()->json(
            new ProjectResource($project),
            201
        );
    }

    /**
     * PUT /api/projects/{id}
     * Actualiza un proyecto
     */
    public function update(UpdateProjectRequest $request, string $id): JsonResponse
    {
        try {
            $userId = auth()->id();
            $this->projectService->updateProject(
                $userId,
                $id,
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
        }
    }

    /**
     * DELETE /api/projects/{id}
     * Elimina un proyecto
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $userId = auth()->id();
            $this->projectService->deleteProject($userId, $id);

            return response()->json(null, 204);
        } catch (UnauthorizedException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 403);
        }
    }

    /**
     * GET /api/projects/search?q={term}
     * Busca proyectos por nombre o descripción
     */
    public function search(Request $request): JsonResponse
    {
        $searchTerm = $request->query('q', '');
        
        if (strlen($searchTerm) < 2) {
            return response()->json([
                'message' => 'El término de búsqueda debe tener al menos 2 caracteres.'
            ], 400);
        }

        $userId = auth()->id();
        $projects = $this->projectService->searchProjects($userId, $searchTerm);

        return response()->json(
            ProjectResource::collection($projects)
        );
    }

    /**
     * GET /api/projects/{id}/statistics
     * Obtiene estadísticas del proyecto
     */
    public function statistics(string $id): JsonResponse
    {
        try {
            $userId = auth()->id();
            $stats = $this->projectService->getProjectStatistics($userId, $id);

            return response()->json($stats);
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
}