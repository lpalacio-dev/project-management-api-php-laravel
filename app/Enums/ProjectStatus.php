<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case IN_PROGRESS = 'InProgress';
    case COMPLETED = 'Completed';
    case ON_HOLD = 'OnHold';
    case ARCHIVED = 'Archived';
    
    /**
     * Obtener todos los valores
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
    
    /**
     * Obtener label legible
     */
    public function label(): string
    {
        return match($this) {
            self::IN_PROGRESS => 'En Progreso',
            self::COMPLETED => 'Completado',
            self::ON_HOLD => 'En Pausa',
            self::ARCHIVED => 'Archivado',
        };
    }
}