<?php

namespace App\Enums;

// File: app/Enums/EquipmentStatus.php  (FILE BARU)
// Status unit USG & PC.

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EquipmentStatus: string implements HasLabel, HasColor
{
    case Aktif = 'aktif';
    case Cadangan = 'cadangan';
    case Rusak = 'rusak';
    case Ditarik = 'ditarik';

    public function getLabel(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Cadangan => 'Cadangan',
            self::Rusak => 'Rusak',
            self::Ditarik => 'Ditarik / tidak dipakai',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Aktif => 'success',
            self::Cadangan => 'info',
            self::Rusak => 'danger',
            self::Ditarik => 'gray',
        };
    }
}