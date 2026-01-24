<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para transformar datos de ProjectMember
 * Equivalente a ProjectMemberDto.cs en .NET
 */
class ProjectMemberResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // IDs
            'project_id' => $this->project_id,
            'user_id' => $this->user_id,
            
            // Información del proyecto (si está cargado)
            'project_name' => $this->whenLoaded('project', 
                fn() => $this->project->name
            ),
            
            // Información del usuario (si está cargado)
            'username' => $this->whenLoaded('user', 
                fn() => $this->user->name
            ),
            'email' => $this->whenLoaded('user', 
                fn() => $this->user->email
            ),
            
            // Rol en el proyecto
            'role' => $this->role,
            'role_label' => $this->role_label,
            'role_badge_color' => $this->role_badge_color,
            
            // Fecha de ingreso
            'joined_date' => $this->joined_date?->toISOString(),
            'days_since_joined' => $this->daysSinceJoined(),
            
            // Timestamps
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}