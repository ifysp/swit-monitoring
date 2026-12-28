<?php

namespace App\Enums;

// File: app/Enums/VisitType.php  (FILE BARU — R-03)

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum VisitType: string implements HasLabel, HasColor
{
    case Troubleshoot = 'troubleshoot';
    case Maintenance = 'maintenance';
    case Pendataan = 'pendataan';
    case Training = 'training';
    case Lainnya = 'lainnya';

    public function getLabel(): string
    {
        return match ($this) {
            self::Troubleshoot => 'Troubleshoot',
            self::Maintenance => 'Maintenance / Cek Rutin',
            self::Pendataan => 'Pendataan Data Lama',
            self::Training => 'Training User',
            self::Lainnya => 'Lainnya',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Troubleshoot => 'danger',
            self::Maintenance => 'info',
            self::Pendataan => 'gray',
            self::Training => 'success',
            self::Lainnya => 'gray',
        };
    }
}
