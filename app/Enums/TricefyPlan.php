<?php

namespace App\Enums;

// File: app/Enums/TricefyPlan.php  (FILE BARU)
// Jenis paket Tricefy.

use Filament\Support\Contracts\HasLabel;

enum TricefyPlan: string implements HasLabel
{
    case Unlimited = 'unlimited';
    case PerStudies = 'per_studies';
    case PerScanner = 'per_scanner';

    public function getLabel(): string
    {
        return match ($this) {
            self::Unlimited => 'Unlimited',
            self::PerStudies => 'Per studies',
            self::PerScanner => 'Per scanner',
        };
    }
}