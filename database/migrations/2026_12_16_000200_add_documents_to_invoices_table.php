<?php

// File: database/migrations/2026_12_16_000200_add_documents_to_invoices_table.php  (FILE BARU)
// Menambah kolom Berita Acara & Tukar Faktur ke tabel invoices (1 BA & 1 tukar faktur per invoice).

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // --- Berita Acara ---
            $table->date('ba_date')->nullable()->after('notes');
            $table->string('ba_file')->nullable()->after('ba_date');

            // --- Tukar Faktur ---
            $table->date('faktur_date')->nullable()->after('ba_file');
            $table->string('faktur_receipt_file')->nullable()->after('faktur_date');   // tanda terima
            $table->string('tax_invoice_number', 100)->nullable()->after('faktur_receipt_file'); // no. faktur pajak
            $table->string('tax_invoice_file')->nullable()->after('tax_invoice_number');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'ba_date', 'ba_file',
                'faktur_date', 'faktur_receipt_file', 'tax_invoice_number', 'tax_invoice_file',
            ]);
        });
    }
};