<?php

namespace App\Enums;

enum UserRole: string
{
    case ChiefEngineer = 'chief_engineer';
    case Technician = 'technician';
    case Viewer = 'viewer';
    case Storekeeper = 'storekeeper';
    case Supervisor = 'supervisor';

    public function label(): string
    {
        return match ($this) {
            self::ChiefEngineer => 'Chief Engineer',
            self::Technician => 'Technician',
            self::Viewer => 'Viewer',
            self::Storekeeper => 'Storekeeper',
            self::Supervisor => 'Maintenance Supervisor',
        };
    }

    public function canWrite(): bool
    {
        return $this !== self::Viewer;
    }
}
