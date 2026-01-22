<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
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
        'name',
        'description',
        'status',
        'owner_id',
        'creation_date',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'creation_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        // Si usas enums nativos de PHP 8.1+:
        // 'status' => ProjectStatus::class,
    ];

    /**
     * Valores por defecto para nuevos registros
     */
    protected $attributes = [
        'status' => 'OnHold',
    ];

    // =========================================================================
    // RELACIONES (Navigation Properties)
    // =========================================================================

    /**
     * Usuario propietario del proyecto
     * Equivalente a: public ApplicationUser Owner
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Tareas del proyecto
     * Equivalente a: public ICollection<Task> Tasks
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Miembros del proyecto
     * Equivalente a: public ICollection<ProjectMember> ProjectMembers
     */
    public function projectMembers(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    /**
     * Relación Many-to-Many conveniente con usuarios
     */
    public function members()
    {
        return $this->belongsToMany(
            User::class,
            'project_members',
            'project_id',
            'user_id'
        )->withPivot('role', 'joined_date')
         ->withTimestamps();
    }

    // =========================================================================
    // MÉTODOS HELPER (Business Logic)
    // =========================================================================

    /**
     * Verifica si un usuario es miembro del proyecto
     */
    public function isMember(int $userId): bool
    {
        return $this->projectMembers()
            ->where('user_id', $userId)
            ->exists();
    }

    /**
     * Verifica si un usuario es el owner
     */
    public function isOwner(int $userId): bool
    {
        return $this->owner_id === $userId;
    }

    /**
     * Obtiene el rol de un usuario en el proyecto
     */
    public function getUserRole(int $userId): ?string
    {
        // Si es el owner
        if ($this->owner_id === $userId) {
            return 'Owner';
        }

        // Buscar en project_members
        $member = $this->projectMembers()
            ->where('user_id', $userId)
            ->first();

        return $member?->role;
    }

    /**
     * Verifica si un usuario puede ver el proyecto
     */
    public function userCanView(int $userId): bool
    {
        return $this->isOwner($userId) || $this->isMember($userId);
    }

    /**
     * Agrega un miembro al proyecto
     */
    public function addMember(int $userId, string $role = 'Member'): ProjectMember
    {
        return $this->projectMembers()->create([
            'user_id' => $userId,
            'role' => $role,
            'joined_date' => now(),
        ]);
    }

    /**
     * Remueve un miembro del proyecto
     */
    public function removeMember(int $userId): bool
    {
        return $this->projectMembers()
            ->where('user_id', $userId)
            ->delete();
    }

    /**
     * Obtiene estadísticas del proyecto
     */
    public function getStatistics(): array
    {
        return [
            'total_tasks' => $this->tasks()->count(),
            'completed_tasks' => $this->tasks()->where('status', 'Completed')->count(),
            'pending_tasks' => $this->tasks()->where('status', 'Pending')->count(),
            'in_progress_tasks' => $this->tasks()->where('status', 'InProgress')->count(),
            'total_members' => $this->projectMembers()->count() + 1, // +1 por el owner
            'overdue_tasks' => $this->tasks()
                ->where('due_date', '<', now())
                ->where('status', '!=', 'Completed')
                ->count(),
        ];
    }

    // =========================================================================
    // SCOPES (Filtros reutilizables)
    // =========================================================================

    /**
     * Scope: Proyectos activos (InProgress)
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'InProgress');
    }

    /**
     * Scope: Proyectos completados
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'Completed');
    }

    /**
     * Scope: Proyectos en pausa
     */
    public function scopeOnHold($query)
    {
        return $query->where('status', 'OnHold');
    }

    /**
     * Scope: Proyectos archivados
     */
    public function scopeArchived($query)
    {
        return $query->where('status', 'Archived');
    }

    /**
     * Scope: Proyectos de un usuario específico (owner o miembro)
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('owner_id', $userId)
            ->orWhereHas('projectMembers', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            });
    }

    /**
     * Scope: Proyectos donde el usuario es owner
     */
    public function scopeOwnedBy($query, int $userId)
    {
        return $query->where('owner_id', $userId);
    }

    /**
     * Scope: Buscar por nombre
     */
    public function scopeSearch($query, string $search)
    {
        return $query->where('name', 'ILIKE', "%{$search}%")
            ->orWhere('description', 'ILIKE', "%{$search}%");
    }

    /**
     * Scope: Ordenar por fecha de creación (más recientes primero)
     */
    public function scopeRecent($query)
    {
        return $query->orderBy('creation_date', 'desc');
    }

    // =========================================================================
    // ACCESSORS & MUTATORS
    // =========================================================================

    /**
     * Accessor: Obtener conteo de miembros (incluyendo owner)
     */
    public function getMembersCountAttribute(): int
    {
        return $this->projectMembers()->count() + 1; // +1 por el owner
    }

    /**
     * Accessor: Obtener conteo de tareas
     */
    public function getTasksCountAttribute(): int
    {
        return $this->tasks()->count();
    }

    /**
     * Accessor: Verificar si el proyecto está activo
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'InProgress';
    }

    /**
     * Accessor: Verificar si el proyecto está completado
     */
    public function getIsCompletedAttribute(): bool
    {
        return $this->status === 'Completed';
    }

    /**
     * Mutator: Convertir nombre a mayúsculas en la primera letra (ejemplo)
     */
    public function setNameAttribute(string $value): void
    {
        $this->attributes['name'] = ucfirst(trim($value));
    }

    // =========================================================================
    // EVENTOS DEL MODELO
    // =========================================================================

    protected static function booted(): void
    {
        // Al crear un proyecto, establecer la fecha de creación
        static::creating(function (Project $project) {
            if (!$project->creation_date) {
                $project->creation_date = now();
            }
        });

        // Al eliminar un proyecto, eliminar sus tareas y membresías
        static::deleting(function (Project $project) {
            $project->tasks()->delete();
            $project->projectMembers()->delete();
        });
    }
}