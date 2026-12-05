<?php

namespace App\Enums;

// File: app/Enums/CustomerType.php  (FILE BARU)

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CustomerType: string implements HasLabel, HasColor
{
    case RumahSakit = 'rumah_sakit';
    case Klinik = 'klinik';
    case Puskesmas = 'puskesmas';
    case PraktikDokter = 'praktik_dokter';
    case Lainnya = 'lainnya';

    public function getLabel(): string
    {
        return match ($this) {
            self::RumahSakit => 'Rumah Sakit',
            self::Klinik => 'Klinik',
            self::Puskesmas => 'Puskesmas',
            self::PraktikDokter => 'Praktik Dokter',
            self::Lainnya => 'Lainnya',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::RumahSakit => 'primary',
            self::Klinik => 'info',
            self::Puskesmas => 'success',
            self::PraktikDokter => 'warning',
            self::Lainnya => 'gray',
        };
    }
}