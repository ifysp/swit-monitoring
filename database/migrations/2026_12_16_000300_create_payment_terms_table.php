<?php

// File: database/migrations/2026_12_16_000300_create_payment_terms_table.php  (FILE BARU)
// Jadwal termin penagihan per invoice. Cash = 1 termin, Cicilan = 2 termin atau lebih.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('term_number');      // termin ke-1, 2, ...
            $table->date('due_date');                         // jatuh tempo (tanggal yang disepakati)
            $table->unsignedBigInteger('amount');             // nominal (Rupiah)
            $table->date('paid_at')->nullable();              // tanggal dibayar (null = belum)
            $table->string('proof_file')->nullable();         // bukti bayar (wajib saat lunas)
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // admin pencatat pembayaran
            $table->timestamps();

            $table->unique(['invoice_id', 'term_number']);
            $table->index(['paid_at', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_terms');
    }
};