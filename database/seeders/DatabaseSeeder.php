<?php

namespace Database\Seeders;

// File: database/seeders/DatabaseSeeder.php  (GANTI SELURUH ISI — versi R-01)
// Dijalankan oleh: php artisan db:seed  atau  php artisan migrate:fresh --seed
// Hanya mengisi MASTER DATA. Akun admin dibuat manual dengan: php artisan make:filament-user

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UsgModelSeeder::class,
        ]);
    }
}