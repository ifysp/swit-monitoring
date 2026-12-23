<?php

namespace App\Enums;

// File: app/Enums/PcOwnership.php  (FILE BARU — R-01)
// Kepemilikan PC.

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

enum PcOwnership: string implements HasLabel, HasColor, HasDescription
{
    case StokSwit = 'stok_swit';     // dibeli dari vendor, belum diserahkan
    case Diserahkan = 'diserahkan';  // PC SWIT yang sudah diserahkan → milik RS
    case MilikRs = 'milik_rs';       // PC lama milik RS (bawaan)

    public function getLabel(): string
    {
        return match ($this) {
            self::StokSwit => 'Stok SWIT',
            self::Diserahkan => 'Diserahkan ke RS',
            self::MilikRs => 'Milik RS (bawaan)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::StokSwit => 'primary',
            self::Diserahkan => 'info',
            self::MilikRs => 'gray',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::StokSwit => 'Dibeli dari vendor, belum diserahkan ke customer',
            self::Diserahkan => 'PC SWIT yang sudah dikirim ke customer (kini milik RS)',
            self::MilikRs => 'PC lama milik rumah sakit',
        };
    }

    /** PC yang dibeli SWIT (punya data pembelian & kode aset). */
    public function isFromSwit(): bool
    {
        return $this !== self::MilikRs;
    }
}
