<?php

// File: database/migrations/2026_12_23_000300_soft_delete_installations_and_visits.php  (FILE BARU — R-03)
// Instalasi & catatan kunjungan bisa masuk tempat sampah dan dipulihkan bersama induknya.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installations', fn (Blueprint $table) => $table->softDeletes());
        Schema::table('service_visits', fn (Blueprint $table) => $table->softDeletes());
    }

    public function down(): void
    {
        Schema::table('installations', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('service_visits', fn (Blueprint $table) => $table->dropSoftDeletes());
    }
};
