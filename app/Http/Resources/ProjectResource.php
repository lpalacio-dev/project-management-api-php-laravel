<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para transformar datos de Project
 * Equivalente a ProjectDto.cs en .NET
 */
class ProjectResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status,
            'creation_date' => $this->creation_date?->toISOString(),
            'owner_id' => $this->owner_id,
            
            // Información del owner (si está cargada)
            'owner_name' => $this->whenLoaded('owner', fn() => $this->owner->name),
            
            // Conteo de miembros (incluyendo owner)
            'members_count' => $this->whenLoaded('projectMembers', 
                fn() => $this->projectMembers->count(), // +1 por el owner
                1 // Default si no está cargado
            ),
            
            // Conteo de tareas (si está cargado)
            'tasks_count' => $this->whenLoaded('tasks', 
                fn() => $this->tasks->count(),
                0
            ),
            
            // Incluir miembros si están cargados (opcional)
            'members' => ProjectMemberResource::collection($this->whenLoaded('projectMembers')),
            
            // Timestamps
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}