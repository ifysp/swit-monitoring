<?php

namespace Database\Seeders;

// File: database/seeders/UsgModelSeeder.php
// Master model USG GE (Voluson, Logiq, Vivid, Versana, Venue, Vscan, Invenia) — termasuk seri lama yang masih banyak dipakai.
// Aman dijalankan berulang: model yang sudah ada tidak dibuat dobel.
// Jalankan: php artisan db:seed --class=UsgModelSeeder

use App\Models\UsgModel;
use Illuminate\Database\Seeder;

class UsgModelSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            // Voluson (Women's Health)
            ['GE', 'Voluson Expert 22'],
            ['GE', 'Voluson Expert 20'],
            ['GE', 'Voluson Expert 18'],
            ['GE', 'Voluson Signature 20'],
            ['GE', 'Voluson Signature 18'],
            ['GE', 'Voluson E10'],
            ['GE', 'Voluson E8'],
            ['GE', 'Voluson E6'],
            ['GE', 'Voluson P18'],
            ['GE', 'Voluson P8'],
            ['GE', 'Voluson P6'],
            ['GE', 'Voluson S10 Expert'],
            ['GE', 'Voluson S8'],
            ['GE', 'Voluson S6'],
            ['GE', 'Voluson Swift'],
            ['GE', 'Voluson Swift+'],
            ['GE', 'Voluson 730 Expert'],
            ['GE', 'Voluson 730 Pro'],
            // Logiq (General Imaging)
            ['GE', 'Logiq E20'],
            ['GE', 'Logiq E10'],
            ['GE', 'Logiq E10s'],
            ['GE', 'Logiq E9'],
            ['GE', 'Logiq Fortis'],
            ['GE', 'Logiq S8'],
            ['GE', 'Logiq S7'],
            ['GE', 'Logiq P10'],
            ['GE', 'Logiq P9'],
            ['GE', 'Logiq P8'],
            ['GE', 'Logiq P7'],
            ['GE', 'Logiq P6'],
            ['GE', 'Logiq P5'],
            ['GE', 'Logiq P3'],
            ['GE', 'Logiq F8'],
            ['GE', 'Logiq F6'],
            ['GE', 'Logiq V5'],
            ['GE', 'Logiq V2'],
            ['GE', 'Logiq e'],
            ['GE', 'Logiq Totus'],
            // Vivid (Cardiovascular)
            ['GE', 'Vivid E95'],
            ['GE', 'Vivid E90'],
            ['GE', 'Vivid E9'],
            ['GE', 'Vivid E80'],
            ['GE', 'Vivid T9'],
            ['GE', 'Vivid T8'],
            ['GE', 'Vivid S70N'],
            ['GE', 'Vivid S60N'],
            ['GE', 'Vivid S6'],
            ['GE', 'Vivid iq'],
            ['GE', 'Vivid Pioneer'],
            // Versana (Primary Care)
            ['GE', 'Versana Essential'],
            ['GE', 'Versana Balance'],
            ['GE', 'Versana Premier'],
            ['GE', 'Versana Active'],
            // Venue (Point of Care)
            ['GE', 'Venue'],
            ['GE', 'Venue Go'],
            ['GE', 'Venue Fit'],
            ['GE', 'Venue 50'],
            ['GE', 'Venue 40'],
            // Vscan (Handheld)
            ['GE', 'Vscan Air CL'],
            ['GE', 'Vscan Air SL'],
            ['GE', 'Vscan Extend'],
            // Invenia (Breast)
            ['GE', 'Invenia ABUS 2.0'],
            ['GE', 'Invenia ABUS Premium'],
        ];

        foreach ($data as [$brand, $model]) {
            UsgModel::withTrashed()->firstOrCreate(
                ['brand' => $brand, 'model' => $model],
                ['is_active' => true],
            );
        }
    }
}
