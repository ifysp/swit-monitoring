<?php

// File: database/migrations/2026_12_15_000100_create_installations_table.php  (FILE BARU)
// 1 item invoice (1 lisensi ViewPoint / 1 akun Tricefy) = maksimal 1 data instalasi.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_item_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('usg_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('workstation_id')->nullable()->constrained()->nullOnDelete();
            $table->date('installed_at');

            // --- ViewPoint 6 ---
            $table->string('app_version', 30)->nullable();   // contoh: 14.5
            $table->string('site_id', 100)->nullable();      // contoh: 90090 DWS

            // --- Tricefy ---
            $table->string('account_email', 150)->nullable();
            $table->text('email_password')->nullable();      // TERENKRIPSI
            $table->text('tricefy_password')->nullable();    // TERENKRIPSI
            $table->string('account_id', 100)->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('site_id');
            $table->index('account_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installations');
    }
};