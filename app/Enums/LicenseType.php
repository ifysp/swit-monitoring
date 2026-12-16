<?php

namespace App\Enums;

// File: app/Enums/LicenseType.php  (FILE BARU)

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LicenseType: string implements HasLabel, HasColor
{
    case Temporary = 'temporary';   // pinjam lisensi site lain sambil menunggu lisensi asli
    case Final = 'final';           // lisensi asli dari principal

    public function getLabel(): string
    {
        return match ($this) {
            self::Temporary => 'Sementara',
            self::Final => 'Final',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Temporary => 'warning',
            self::Final => 'success',
        };
    }
}