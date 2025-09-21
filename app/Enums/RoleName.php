<?php

namespace App\Enums;

enum RoleName: string
{
    case SPEAKER = 'Speaker';
    case REVIEWER = 'Reviewer';
    case ADMINISTRATOR = 'Administrator';

    /**
     * Get all role names as array
     */
    public static function all(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get role names for validation rules
     */
    public static function validationRule(): string
    {
        return 'in:' . implode(',', self::all());
    }
}
