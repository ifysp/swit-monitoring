<?php

// File: database/migrations/2026_12_05_000300_create_rooms_table.php  (FILE BARU)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);                 // Poli Obgyn, Radiologi, dll.
            $table->string('location', 150)->nullable(); // Gedung A Lt. 2
            $table->string('pic_name', 150)->nullable(); // PIC ruangan (dokter/perawat)
            $table->string('pic_phone', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['customer_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};