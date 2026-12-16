<?php

// File: database/migrations/2026_12_15_000200_create_vp_licenses_table.php  (FILE BARU)
// Lisensi ViewPoint per instalasi. Riwayat disimpan: hanya 1 yang aktif (is_active = true).

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vp_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('installation_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                       // temporary | final
            $table->string('source_site_id', 100)->nullable(); // untuk temporary: Site ID asal lisensi yang dipinjam
            $table->string('file_path');                      // file .lic
            $table->string('original_name')->nullable();      // nama file asli saat upload
            $table->date('issued_at');                        // tanggal lisensi dipasang
            $table->date('valid_until')->nullable();          // default 31/12/2099
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['installation_id', 'is_active']);
            $table->index(['type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vp_licenses');
    }
};