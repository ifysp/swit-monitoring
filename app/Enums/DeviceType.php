<?php

namespace App\Enums;

// Jenis perangkat PC. Tricefy & ViewPoint boleh di laptop asal spesifikasinya memadai.

use Filament\Support\Contracts\HasLabel;

enum DeviceType: string implements HasLabel
{
    case Desktop = 'desktop';
    case Aio = 'aio';
    case Laptop = 'laptop';

    public function getLabel(): string
    {
        return match ($this) {
            self::Desktop => 'PC Desktop',
            self::Aio => 'AIO',
            self::Laptop => 'Laptop',
        };
    }
}
