<?php

namespace App\Http\Controllers;

use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Http\Requests\ProjectMember\AddProjectMemberRequest;
use App\Http\Requests\ProjectMember\UpdateProjectMemberRoleRequest;
use App\Http\Resources\ProjectMemberResource;
use App\Services\ProjectMemberService;
use Illuminate\Http\JsonResponse;

/**
 * Controller para gestión de Miembros de Proyectos
 * Equivalente a ProjectMemberController.cs en .NET
 */
class ProjectMemberController extends Controller
{
    public function __construct(
        private ProjectMemberService $memberService
    ) {
        
    }

    /**
     * GET /api/projects/{projectId}/members
     * Lista todos los miembros del proyecto
     */
    public function index(string $projectId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $members = $this->memberService->getProjectMembers($userId, $projectId);

            return response()->json(
                ProjectMemberResource::collection($members)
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
     * GET /api/projects/{projectId}/members/{memberId}
     * Obtiene un miembro específico
     */
    public function show(string $projectId, int $memberId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $member = $this->memberService->getProjectMember($userId, $projectId, $memberId);

            return response()->json(
                new ProjectMemberResource($member)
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
     * POST /api/projects/{projectId}/members
     * Agrega un nuevo miembro al proyecto
     */
    public function store(AddProjectMemberRequest $request, string $projectId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $member = $this->memberService->addProjectMember(
                $userId,
                $projectId,
                $request->validated()
            );

            return response()->json(
                new ProjectMemberResource($member),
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
        } catch (\InvalidOperationException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 409); // 409 Conflict
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * PUT /api/projects/{projectId}/members/{memberId}
     * Actualiza el rol de un miembro
     */
    public function update(
        UpdateProjectMemberRoleRequest $request,
        string $projectId,
        int $memberId
    ): JsonResponse {
        try {
            $userId = auth()->id();
            $this->memberService->updateProjectMemberRole(
                $userId,
                $projectId,
                $memberId,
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
        } catch (\InvalidOperationException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * DELETE /api/projects/{projectId}/members/{memberId}
     * Elimina un miembro del proyecto
     */
    public function destroy(string $projectId, int $memberId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $this->memberService->removeProjectMember($userId, $projectId, $memberId);

            return response()->json(null, 204);
        } catch (NotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 404);
        } catch (UnauthorizedException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 403);
        } catch (\InvalidOperationException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * POST /api/projects/{projectId}/members/leave
     * El usuario actual abandona el proyecto
     */
    public function leave(string $projectId): JsonResponse
    {
        try {
            $userId = auth()->id();
            $this->memberService->leaveProject($userId, $projectId);

            return response()->json([
                'message' => 'Has abandonado el proyecto exitosamente.'
            ], 204);
        } catch (NotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 404);
        } catch (\InvalidOperationException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }
}