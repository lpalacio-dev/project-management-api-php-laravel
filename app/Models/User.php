<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * Los abilities que el usuario puede tener en sus tokens
     * (Opcional: para permisos granulares en tokens)
     */
    protected $tokenAbilities = ['*']; // Todas las habilidades por defecto

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',              // Username
        'email',
        'password',
        'phone_number',
        'registration_date',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     * Equivalente a tus casts en .NET
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_number_verified_at' => 'datetime',
        'registration_date' => 'datetime',
        'password' => 'hashed',
    ];

    // =========================================================================
    // RELACIONES (Equivalente a Navigation Properties en .NET)
    // =========================================================================

    /**
     * Proyectos donde el usuario es Owner
     * Equivalente a: public ICollection<Project> OwnedProjects
     */
    public function ownedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'owner_id');
    }

    /**
     * Tareas asignadas al usuario
     * Equivalente a: public ICollection<Task> AssignedTasks
     */
    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to_id');
    }

    /**
     * Membresías de proyectos (relación N:M)
     * Equivalente a: public ICollection<ProjectMember> ProjectMemberships
     */
    public function projectMemberships(): HasMany
    {
        return $this->hasMany(ProjectMember::class, 'user_id');
    }

    /**
     * Proyectos donde es miembro (a través de ProjectMember)
     * Relación Many-to-Many conveniente
     */
    public function memberProjects()
    {
        return $this->belongsToMany(
            Project::class,
            'project_members',
            'user_id',
            'project_id'
        )->withPivot('role', 'joined_date')
         ->withTimestamps();
    }

    // =========================================================================
    // MÉTODOS HELPER (Business Logic)
    // =========================================================================

    /**
     * Obtiene todos los proyectos del usuario (como owner o miembro)
     */
    public function getAllProjects()
    {
        return Project::where('owner_id', $this->id)
            ->orWhereHas('projectMembers', function ($query) {
                $query->where('user_id', $this->id);
            })
            ->get();
    }

    /**
     * Verifica si el usuario es miembro de un proyecto
     */
    public function isMemberOfProject(string $projectId): bool
    {
        return $this->projectMemberships()
            ->where('project_id', $projectId)
            ->exists();
    }

    /**
     * Verifica si el usuario es owner de un proyecto
     */
    public function isOwnerOfProject(string $projectId): bool
    {
        return $this->ownedProjects()
            ->where('id', $projectId)
            ->exists();
    }

    /**
     * Obtiene el rol del usuario en un proyecto
     */
    public function getRoleInProject(string $projectId): ?string
    {
        $project = Project::find($projectId);
        
        if (!$project) {
            return null;
        }

        // Si es el owner
        if ($project->owner_id === $this->id) {
            return 'Owner';
        }

        // Buscar en project_members
        $member = $this->projectMemberships()
            ->where('project_id', $projectId)
            ->first();

        return $member?->role;
    }

    /**
     * Verifica si el usuario tiene un rol global específico
     */
    public function hasGlobalRole(string $role): bool
    {
        return $this->hasRole($role);
    }

    /**
     * Verifica si es administrador global
     */
    public function isGlobalAdmin(): bool
    {
        return $this->hasRole('Admin');
    }

    // =========================================================================
    // SCOPES (Filtros reutilizables)
    // =========================================================================

    /**
     * Scope: Usuarios registrados en un rango de fechas
     */
    public function scopeRegisteredBetween($query, $startDate, $endDate)
    {
        return $query->whereBetween('registration_date', [$startDate, $endDate]);
    }

    /**
     * Scope: Usuarios con rol específico
     */
    public function scopeWithGlobalRole($query, string $role)
    {
        return $query->role($role); // Método de Spatie
    }

    // =========================================================================
    // ACCESSORS & MUTATORS
    // =========================================================================

    /**
     * Accessor: Obtener el username (alias de name)
     */
    public function getUsernameAttribute(): string
    {
        return $this->name;
    }

    /**
     * Accessor: Verificar si el email está verificado
     */
    public function getIsEmailVerifiedAttribute(): bool
    {
        return $this->email_verified_at !== null;
    }

    /**
     * Accessor: Verificar si el teléfono está verificado
     */
    public function getIsPhoneVerifiedAttribute(): bool
    {
        return $this->phone_number_verified_at !== null;
    }
}