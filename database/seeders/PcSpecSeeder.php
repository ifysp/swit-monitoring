<?php

namespace Database\Seeders;

// File: database/seeders/PcSpecSeeder.php  (FILE BARU)
// Data awal dari "PC rekomendasi kantor" di sistem lama + 1 template PC milik RS.

use App\Enums\PcRole;
use App\Enums\PcSource;
use App\Models\PcSpec;
use Illuminate\Database\Seeder;

class PcSpecSeeder extends Seeder
{
    public function run(): void
    {
        PcSpec::withTrashed()->firstOrCreate(
            ['name' => 'Paket VP6 Rekomendasi Kantor'],
            [
                'source' => PcSource::PaketViewpoint,
                'role' => PcRole::ServerClient,
                'cpu' => 'Intel Core i5-10400F (Cache 12M, up to 4.3 GHz)',
                'vga' => 'Nvidia GTX 750 Ti 4 GB DDR5',
                'ram' => '16 GB DDR4 PC21300 2666 MHz',
                'storage' => 'SSD NVMe 256 GB M.2 PCIe 3.0',
                'is_active' => true,
            ],
        );

        PcSpec::withTrashed()->firstOrCreate(
            ['name' => 'PC Milik RS (spek belum dicatat)'],
            [
                'source' => PcSource::MilikRs,
                'notes' => 'Template umum untuk PC rumah sakit yang spesifikasinya belum diketahui.',
                'is_active' => true,
            ],
        );
    }
}