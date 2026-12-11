<?php

// File: database/migrations/2026_12_11_000100_create_purchase_orders_table.php  (FILE BARU)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('po_number', 100);            // nomor PO dari RS/klinik
            $table->date('po_date');
            $table->string('file_path')->nullable();     // scan/PDF PO
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Nomor PO unik per customer (RS berbeda bisa saja memakai nomor yang sama)
            $table->unique(['customer_id', 'po_number']);
            $table->index('po_date');
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->string('product', 20);               // App\Enums\Product
            $table->unsignedInteger('quantity')->default(1);
            $table->string('description')->nullable();  // contoh: "untuk Poli Obgyn", "paket Unlimited 3 tahun"
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
    }
};
