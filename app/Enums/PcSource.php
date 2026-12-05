<?php

namespace App\Enums;

// File: app/Enums/PcSource.php  (FILE BARU — buat folder app/Enums)

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Asal PC: dari paket pembelian ViewPoint, atau PC yang sudah ada di RS. */
enum PcSource: string implements HasLabel, HasColor
{
    case PaketViewpoint = 'paket_viewpoint';
    case MilikRs = 'milik_rs';

    public function getLabel(): string
    {
        return match ($this) {
            self::PaketViewpoint => 'Paket ViewPoint',
            self::MilikRs => 'Milik RS',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::PaketViewpoint => 'primary',
            self::MilikRs => 'gray',
        };
    }
}