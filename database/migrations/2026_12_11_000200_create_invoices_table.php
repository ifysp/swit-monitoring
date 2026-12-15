<?php

// File: database/migrations/2026_12_11_000200_create_invoices_table.php  (FILE BARU)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->restrictOnDelete();
            $table->string('invoice_number', 100)->unique();   // nomor invoice perusahaan (unik)
            $table->date('invoice_date');                      // tanggal rilis invoice
            $table->unsignedBigInteger('final_price');         // harga final / grand total (Rupiah, tanpa sen)
            $table->string('payment_method', 10);              // cash | cicil
            $table->string('file_path')->nullable();           // file invoice
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('invoice_date');
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('product', 20);                     // viewpoint | tricefy

            // --- ViewPoint 6 ---
            $table->string('vp_package', 100)->nullable();     // Obgyn / Cardiac / Radiology (input bebas)
            $table->string('ge_order_number', 100)->nullable();// no. order dari principal GE Healthcare

            // --- Tricefy ---
            $table->string('tricefy_plan', 20)->nullable();    // unlimited | per_studies | per_scanner
            $table->unsignedInteger('study_quota')->nullable();   // jumlah studies/pasien
            $table->unsignedInteger('scanner_quota')->nullable(); // jumlah scanner
            $table->unsignedTinyInteger('contract_years')->nullable(); // masa kontrak (tahun)

            $table->text('notes')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};