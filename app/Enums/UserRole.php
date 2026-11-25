<?php

namespace App\Enums;

enum UserRole: string
{
    case ChiefEngineer = 'chief_engineer';
    case Technician = 'technician';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::ChiefEngineer => 'Chief Engineer',
            self::Technician => 'Technician',
            self::Viewer => 'Viewer',
        };
    }

    public function canWrite(): bool
    {
        return $this !== self::Viewer;
    }
}
