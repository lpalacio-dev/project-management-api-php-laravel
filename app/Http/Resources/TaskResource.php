<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para transformar datos de Task
 * Equivalente a TaskDto.cs en .NET
 */
class TaskResource extends JsonResource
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
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'due_date' => $this->due_date?->toISOString(),
            'project_id' => $this->project_id,
            'assigned_to_id' => $this->assigned_to_id,
            
            // Información del usuario asignado (si está cargado)
            'assigned_to_name' => $this->whenLoaded('assignedUser', 
                fn() => $this->assignedUser?->name
            ),
            
            // Información adicional útil
            'is_overdue' => $this->isOverdue(),
            'days_until_due' => $this->daysUntilDue(),
            
            // Labels traducidos
            'status_label' => $this->status_label,
            'priority_label' => $this->priority_label,
            'priority_color' => $this->priority_color,
            
            // Timestamps
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}