<?php

// File: database/migrations/2026_12_01_000100_create_usg_models_table.php  (FILE BARU)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usg_models', function (Blueprint $table) {
            $table->id();
            $table->string('brand', 100);              // Merk, contoh: GE
            $table->string('model', 150);              // Model, contoh: Voluson E10
            $table->boolean('is_active')->default(true); // false = disembunyikan dari form
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();                     // hapus = masuk "Data terhapus", bisa dipulihkan

            $table->unique(['brand', 'model']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usg_models');
    }
};
