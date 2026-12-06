<?php

// File: database/migrations/2026_12_05_000500_create_workstations_table.php  (FILE BARU)
// Unit PC nyata (workstation/server) di ruangan.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workstations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pc_spec_id')->constrained('pc_specs')->restrictOnDelete();
            $table->string('hostname', 100);                     // contoh: USER01
            $table->string('serial_number', 100)->nullable()->unique();
            $table->string('ip_address', 45)->nullable();
            $table->string('remote_id', 100)->nullable();        // AnyDesk / TeamViewer ID
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('aktif');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('hostname');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workstations');
    }
};