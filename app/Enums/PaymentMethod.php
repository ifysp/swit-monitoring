<?php

namespace App\Enums;

// File: app/Enums/PaymentMethod.php  (FILE BARU)

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel, HasColor
{
    case Cash = 'cash';
    case Cicil = 'cicil';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Cicil => 'Cicilan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Cash => 'success',
            self::Cicil => 'warning',
        };
    }
}