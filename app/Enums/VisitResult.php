<?php

namespace App\Enums;

// File: app/Enums/VisitResult.php  (FILE BARU — R-03)

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum VisitResult: string implements HasLabel, HasColor
{
    case Selesai = 'selesai';
    case Pending = 'pending';
    case FollowUp = 'follow_up';

    public function getLabel(): string
    {
        return match ($this) {
            self::Selesai => 'Selesai',
            self::Pending => 'Pending',
            self::FollowUp => 'Perlu follow up',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Selesai => 'success',
            self::Pending => 'warning',
            self::FollowUp => 'danger',
        };
    }
}
