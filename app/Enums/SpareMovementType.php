<?php

namespace App\Enums;

enum SpareMovementType: string
{
    case Receipt = 'receipt';
    case Issue = 'issue';
    case Correction = 'correction';

    public function label(): string
    {
        return match ($this) {
            self::Receipt => 'Receipt',
            self::Issue => 'Issue',
            self::Correction => 'Correction',
        };
    }
}
