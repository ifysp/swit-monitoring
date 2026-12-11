<?php

namespace App\Enums;

// File: app/Enums/Product.php  (FILE BARU)
// Produk yang dijual. Dipakai di PO (T-07), Invoice (T-08), Instalasi (T-09).

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Product: string implements HasLabel, HasColor
{
    case Viewpoint = 'viewpoint';
    case Tricefy = 'tricefy';

    public function getLabel(): string
    {
        return match ($this) {
            self::Viewpoint => 'ViewPoint 6',
            self::Tricefy => 'Tricefy',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Viewpoint => 'primary',
            self::Tricefy => 'info',
        };
    }
}
