<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    use HasFactory, HasUuids;

    /**
     * Indica que la clave primaria es UUID
     */
    protected $keyType = 'string';
    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'title',
        'description',
        'status',
        'priority',
        'due_date',
        'project_id',
        'assigned_to_id',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'due_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        // Si usas enums nativos:
        'status' => TaskStatus::class,
        'priority' => TaskPriority::class,
    ];

    /**
     * Valores por defecto
     */
    protected $attributes = [
        'status' => 'Pending',
    ];

    // =========================================================================
    // RELACIONES (Navigation Properties)
    // =========================================================================

    /**
     * Proyecto al que pertenece la tarea
     * Equivalente a: public Project Project
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Usuario asignado a la tarea
     * Equivalente a: public ApplicationUser? AssignedUser
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    // =========================================================================
    // MÉTODOS HELPER
    // =========================================================================

    /**
     * Verifica si la tarea está completada
     */
    public function isCompleted(): bool
    {
        return $this->status === 'Completed';
    }

    /**
     * Verifica si la tarea está pendiente
     */
    public function isPending(): bool
    {
        return $this->status === 'Pending';
    }

    /**
     * Verifica si la tarea está en progreso
     */
    public function isInProgress(): bool
    {
        return $this->status === 'InProgress';
    }

    /**
     * Verifica si la tarea está vencida
     */
    public function isOverdue(): bool
    {
        if (!$this->due_date || $this->isCompleted()) {
            return false;
        }

        return $this->due_date->isPast();
    }

    /**
     * Verifica si la tarea está asignada
     */
    public function isAssigned(): bool
    {
        return $this->assigned_to_id !== null;
    }

    /**
     * Verifica si la tarea está asignada a un usuario específico
     */
    public function isAssignedTo(int $userId): bool
    {
        return $this->assigned_to_id === $userId;
    }

    /**
     * Marca la tarea como completada
     */
    public function markAsCompleted(): bool
    {
        $this->status = 'Completed';
        return $this->save();
    }

    /**
     * Marca la tarea como pendiente
     */
    public function markAsPending(): bool
    {
        $this->status = 'Pending';
        return $this->save();
    }

    /**
     * Asigna la tarea a un usuario
     */
    public function assignTo(int $userId): bool
    {
        $this->assigned_to_id = $userId;
        return $this->save();
    }

    /**
     * Desasigna la tarea
     */
    public function unassign(): bool
    {
        $this->assigned_to_id = null;
        return $this->save();
    }

    /**
     * Obtiene los días restantes hasta la fecha límite
     */
    public function daysUntilDue(): ?int
    {
        if (!$this->due_date) {
            return null;
        }

        return now()->diffInDays($this->due_date, false);
    }

    // =========================================================================
    // SCOPES (Filtros reutilizables)
    // =========================================================================

    /**
     * Scope: Tareas pendientes
     */
    public function scopePending($query)
    {
        return $query->where('status', 'Pending');
    }

    /**
     * Scope: Tareas en progreso
     */
    public function scopeInProgress($query)
    {
        return $query->where('status', 'InProgress');
    }

    /**
     * Scope: Tareas completadas
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'Completed');
    }

    /**
     * Scope: Tareas con prioridad específica
     */
    public function scopeByPriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    /**
     * Scope: Tareas de alta prioridad
     */
    public function scopeHighPriority($query)
    {
        return $query->where('priority', 'High');
    }

    /**
     * Scope: Tareas asignadas a un usuario
     */
    public function scopeAssignedTo($query, int $userId)
    {
        return $query->where('assigned_to_id', $userId);
    }

    /**
     * Scope: Tareas sin asignar
     */
    public function scopeUnassigned($query)
    {
        return $query->whereNull('assigned_to_id');
    }

    /**
     * Scope: Tareas vencidas
     */
    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now())
            ->where('status', '!=', 'Completed');
    }

    /**
     * Scope: Tareas con fecha límite próxima (próximos X días)
     */
    public function scopeDueSoon($query, int $days = 7)
    {
        return $query->whereBetween('due_date', [now(), now()->addDays($days)])
            ->where('status', '!=', 'Completed');
    }

    /**
     * Scope: Tareas de un proyecto específico
     */
    public function scopeForProject($query, string $projectId)
    {
        return $query->where('project_id', $projectId);
    }

    /**
     * Scope: Buscar por título o descripción
     */
    public function scopeSearch($query, string $search)
    {
        return $query->where('title', 'ILIKE', "%{$search}%")
            ->orWhere('description', 'ILIKE', "%{$search}%");
    }

    /**
     * Scope: Ordenar por prioridad (High > Medium > Low)
     */
    public function scopeOrderByPriority($query, string $direction = 'desc')
    {
        $order = [
            'High' => 3,
            'Medium' => 2,
            'Low' => 1,
        ];

        return $query->orderByRaw(
            "CASE 
                WHEN priority = 'High' THEN 3 
                WHEN priority = 'Medium' THEN 2 
                WHEN priority = 'Low' THEN 1 
                ELSE 0 
            END {$direction}"
        );
    }

    /**
     * Scope: Ordenar por fecha de vencimiento
     */
    public function scopeOrderByDueDate($query, string $direction = 'asc')
    {
        return $query->orderBy('due_date', $direction);
    }

    // =========================================================================
    // ACCESSORS & MUTATORS
    // =========================================================================

    /**
     * Accessor: Obtener el nombre del usuario asignado
     */
    public function getAssignedToNameAttribute(): ?string
    {
        return $this->assignedUser?->name;
    }

    /**
     * Accessor: Obtener estado formateado
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'Pending' => 'Pendiente',
            'InProgress' => 'En Progreso',
            'Completed' => 'Completada',
            default => $this->status,
        };
    }

    /**
     * Accessor: Obtener prioridad formateada
     */
    public function getPriorityLabelAttribute(): string
    {
        return match($this->priority) {
            'High' => 'Alta',
            'Medium' => 'Media',
            'Low' => 'Baja',
            default => $this->priority ?? 'Sin prioridad',
        };
    }

    /**
     * Accessor: Obtener color según prioridad
     */
    public function getPriorityColorAttribute(): string
    {
        return match($this->priority) {
            'High' => 'red',
            'Medium' => 'yellow',
            'Low' => 'green',
            default => 'gray',
        };
    }

    /**
     * Accessor: Verificar si está vencida
     */
    public function getIsOverdueAttribute(): bool
    {
        return $this->isOverdue();
    }

    /**
     * Mutator: Convertir título a capitalizado
     */
    public function setTitleAttribute(string $value): void
    {
        $this->attributes['title'] = ucfirst(trim($value));
    }

    // =========================================================================
    // EVENTOS DEL MODELO
    // =========================================================================

    protected static function booted(): void
    {
        // Al crear una tarea, establecer estado por defecto
        static::creating(function (Task $task) {
            if (!$task->status) {
                $task->status = 'Pending';
            }
        });

        // Al actualizar, verificar cambios de estado
        static::updating(function (Task $task) {
            // Ejemplo: Si se marca como completada, registrar en log (puedes agregar)
            if ($task->isDirty('status') && $task->status === 'Completed') {
                // Aquí podrías disparar eventos, notificaciones, etc.
                \Log::info("Tarea {$task->id} completada");
            }
        });
    }
}