<?php

// File: database/migrations/2026_12_05_000400_create_usg_units_table.php  (FILE BARU)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usg_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usg_model_id')->constrained('usg_models')->restrictOnDelete();
            $table->string('serial_number', 100)->unique();               // SN mesin
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete(); // null = belum ditempatkan
            $table->string('status', 20)->default('aktif');               // App\Enums\EquipmentStatus
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usg_units');
    }
};