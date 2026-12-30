<?php

namespace App\Enums;

// Alasan RS memakai PC sendiri walau sudah diberi PC SWIT (kondisi C).

use Filament\Support\Contracts\HasLabel;

enum SwapReason: string implements HasLabel
{
    case SpekLebihTinggi = 'spek_lebih_tinggi';
    case InginAio = 'ingin_aio';
    case Lainnya = 'lainnya';

    public function getLabel(): string
    {
        return match ($this) {
            self::SpekLebihTinggi => 'Spek PC RS Lebih Tinggi',
            self::InginAio => 'RS Ingin Pakai AIO',
            self::Lainnya => 'Lainnya',
        };
    }
}
