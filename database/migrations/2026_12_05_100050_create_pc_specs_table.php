<?php

// File: database/migrations/2026_12_05_000100_create_pc_specs_table.php  (FILE BARU)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pc_specs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();     // contoh: "Paket VP6 Standar 2026"
            $table->string('source', 30);              // paket_viewpoint | milik_rs  (App\Enums\PcSource)
            $table->string('role', 30)->nullable();    // standalone | server_client | server | client
            $table->string('cpu', 150)->nullable();
            $table->string('ram', 100)->nullable();
            $table->string('storage', 150)->nullable();
            $table->string('vga', 150)->nullable();
            $table->string('os', 100)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pc_specs');
    }
};