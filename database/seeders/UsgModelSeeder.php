<?php

namespace Database\Seeders;

// File: database/seeders/UsgModelSeeder.php  (FILE BARU)
// Data awal diambil dari sistem lama. Aman dijalankan berulang (tidak dobel).

use App\Models\UsgModel;
use Illuminate\Database\Seeder;

class UsgModelSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['GE', 'Logiq E10s'],
            ['GE', 'Logiq P9'],
            ['GE', 'Vivid E95'],
            ['GE', 'Voluson E10'],
            ['GE', 'Voluson Expert 22'],
            ['GE', 'Voluson P18'],
            ['GE', 'Voluson Signature 20'],
        ];

        foreach ($data as [$brand, $model]) {
            UsgModel::withTrashed()->firstOrCreate(
                ['brand' => $brand, 'model' => $model],
                ['is_active' => true],
            );
        }
    }
}
