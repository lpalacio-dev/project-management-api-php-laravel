<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class ProjectMember extends Model
{
    use HasFactory;

    /**
     * La tabla asociada al modelo
     */
    protected $table = 'project_members';

    /**
     * Clave primaria compuesta (project_id, user_id)
     * Laravel no soporta claves compuestas nativamente,
     * pero podemos manejarlas manualmente
     */
    protected $primaryKey = null;
    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'project_id',
        'user_id',
        'role',
        'joined_date',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'joined_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Valores por defecto
     */
    protected $attributes = [
        'role' => 'Member',
    ];

    // =========================================================================
    // RELACIONES
    // =========================================================================

    /**
     * Proyecto al que pertenece la membresía
     * Equivalente a: public Project Project
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Usuario miembro del proyecto
     * Equivalente a: public ApplicationUser User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // =========================================================================
    // MÉTODOS HELPER
    // =========================================================================

    /**
     * Verifica si el miembro es Admin del proyecto
     */
    public function isAdmin(): bool
    {
        return $this->role === 'Admin';
    }

    /**
     * Verifica si el miembro es Owner del proyecto
     */
    public function isOwner(): bool
    {
        return $this->role === 'Owner';
    }

    /**
     * Verifica si el miembro es Member regular
     */
    public function isMember(): bool
    {
        return $this->role === 'Member';
    }

    /**
     * Verifica si puede gestionar miembros (Owner o Admin)
     */
    public function canManageMembers(): bool
    {
        return in_array($this->role, ['Owner', 'Admin']);
    }

    /**
     * Verifica si puede modificar el proyecto (solo Owner)
     */
    public function canModifyProject(): bool
    {
        return $this->role === 'Owner';
    }

    /**
     * Obtiene el nombre del usuario
     */
    public function getUserName(): string
    {
        return $this->user->name;
    }

    /**
     * Obtiene el email del usuario
     */
    public function getUserEmail(): string
    {
        return $this->user->email;
    }

    /**
     * Calcula los días desde que se unió
     */
    public function daysSinceJoined(): int
    {
        return $this->joined_date->diffInDays(now());
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    /**
     * Scope: Miembros de un proyecto específico
     */
    public function scopeForProject($query, string $projectId)
    {
        return $query->where('project_id', $projectId);
    }

    /**
     * Scope: Membresías de un usuario específico
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope: Solo admins del proyecto
     */
    public function scopeAdmins($query)
    {
        return $query->where('role', 'Admin');
    }

    /**
     * Scope: Solo members regulares
     */
    public function scopeRegularMembers($query)
    {
        return $query->where('role', 'Member');
    }

    /**
     * Scope: Owners (aunque generalmente solo hay uno)
     */
    public function scopeOwners($query)
    {
        return $query->where('role', 'Owner');
    }

    /**
     * Scope: Miembros con un rol específico
     */
    public function scopeWithRole($query, string $role)
    {
        return $query->where('role', $role);
    }

    /**
     * Scope: Miembros que se unieron recientemente (últimos X días)
     */
    public function scopeRecentlyJoined($query, int $days = 30)
    {
        return $query->where('joined_date', '>=', now()->subDays($days));
    }

    /**
     * Scope: Ordenar por fecha de ingreso
     */
    public function scopeOrderByJoinedDate($query, string $direction = 'desc')
    {
        return $query->orderBy('joined_date', $direction);
    }

    // =========================================================================
    // ACCESSORS & MUTATORS
    // =========================================================================

    /**
     * Accessor: Obtener rol formateado
     */
    public function getRoleLabelAttribute(): string
    {
        return match($this->role) {
            'Owner' => 'Propietario',
            'Admin' => 'Administrador',
            'Member' => 'Miembro',
            default => $this->role,
        };
    }

    /**
     * Accessor: Obtener badge color según rol
     */
    public function getRoleBadgeColorAttribute(): string
    {
        return match($this->role) {
            'Owner' => 'purple',
            'Admin' => 'blue',
            'Member' => 'green',
            default => 'gray',
        };
    }

    // =========================================================================
    // SOBRESCRIBIR MÉTODOS PARA CLAVES COMPUESTAS
    // =========================================================================

    /**
     * Sobrescribe el método setKeysForSaveQuery para manejar claves compuestas
     */
    protected function setKeysForSaveQuery($query): Builder
    {
        $query->where('project_id', $this->getAttribute('project_id'))
              ->where('user_id', $this->getAttribute('user_id'));

        return $query;
    }

    /**
     * Sobrescribe el método setKeysForSelectQuery
     */
    protected function setKeysForSelectQuery($query): Builder
    {
        $query->where('project_id', $this->getAttribute('project_id'))
              ->where('user_id', $this->getAttribute('user_id'));

        return $query;
    }

    /**
     * Método helper para encontrar por clave compuesta
     */
    public static function findByCompositeKey(string $projectId, int $userId): ?self
    {
        return self::where('project_id', $projectId)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * Método helper para verificar existencia por clave compuesta
     */
    public static function existsByCompositeKey(string $projectId, int $userId): bool
    {
        return self::where('project_id', $projectId)
            ->where('user_id', $userId)
            ->exists();
    }

    // =========================================================================
    // VALIDACIONES Y REGLAS DE NEGOCIO
    // =========================================================================

    /**
     * Roles válidos permitidos
     */
    public static function getValidRoles(): array
    {
        return ['Owner', 'Admin', 'Member'];
    }

    /**
     * Verifica si un rol es válido
     */
    public static function isValidRole(string $role): bool
    {
        return in_array($role, self::getValidRoles());
    }

    // =========================================================================
    // EVENTOS DEL MODELO
    // =========================================================================

    protected static function booted(): void
    {
        // Al crear una membresía, establecer joined_date
        static::creating(function (ProjectMember $member) {
            if (!$member->joined_date) {
                $member->joined_date = now();
            }

            // Validar que el rol sea válido
            if (!self::isValidRole($member->role)) {
                throw new \InvalidArgumentException(
                    "Rol '{$member->role}' no es válido. Roles permitidos: " . 
                    implode(', ', self::getValidRoles())
                );
            }
        });

        // Antes de actualizar, validar rol
        static::updating(function (ProjectMember $member) {
            if ($member->isDirty('role') && !self::isValidRole($member->role)) {
                throw new \InvalidArgumentException(
                    "Rol '{$member->role}' no es válido."
                );
            }
        });

        // Al eliminar, verificar que no sea el owner (opcional, manejar en servicio)
        static::deleting(function (ProjectMember $member) {
            if ($member->role === 'Owner') {
                throw new \RuntimeException(
                    'No se puede eliminar al Owner del proyecto desde ProjectMember. ' .
                    'El Owner debe transferir propiedad primero.'
                );
            }
        });
    }
}