<?php

namespace App\Enums;

enum ServiceStatus: string
{
    case InService = 'in_service';
    case Withdrawn = 'withdrawn';
    case UnderMaintenance = 'under_maintenance';

    public function label(): string
    {
        return match ($this) {
            self::InService => 'In service',
            self::Withdrawn => 'Withdrawn',
            self::UnderMaintenance => 'Under maintenance',
        };
    }
}
