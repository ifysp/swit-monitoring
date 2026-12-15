<?php

namespace App\Support;

// File: app/Support/Rupiah.php  (FILE BARU — buat folder app/Support)

class Rupiah
{
    /** 50000000 -> "Rp 50.000.000" */
    public static function format(int|float|string|null $value): string
    {
        return 'Rp ' . number_format((float) ($value ?? 0), 0, ',', '.');
    }
}