<?php

namespace App\Enums;

enum TaskStatus: string
{
    case PENDING = 'Pending';
    case IN_PROGRESS = 'InProgress';
    case COMPLETED = 'Completed';
    
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
    
    public function label(): string
    {
        return match($this) {
            self::PENDING => 'Pendiente',
            self::IN_PROGRESS => 'En Progreso',
            self::COMPLETED => 'Completada',
        };
    }
}