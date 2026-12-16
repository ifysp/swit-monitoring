<?php

// File: database/migrations/2026_12_16_000100_create_tricefy_activations_table.php  (FILE BARU)
// Aktivasi akun Tricefy. Tanggal aktivasi boleh berbeda (lebih lambat) dari tanggal instalasi.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tricefy_activations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('installation_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('activated_at');   // mulai kontrak
            $table->date('expires_at');     // akhir kontrak (otomatis: mulai + masa kontrak - 1 hari, bisa diubah)
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tricefy_activations');
    }
};