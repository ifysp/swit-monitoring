<?php

// File: database/migrations/2026_12_23_000200_legacy_installations_and_service_visits.php  (FILE BARU — R-03)
// 1) Instalasi lama (tanpa PO/invoice): invoice_item_id boleh kosong, produk disimpan di instalasi.
// 2) Catatan kunjungan / troubleshoot per customer.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installations', function (Blueprint $table) {
            $table->foreignId('invoice_item_id')->nullable()->change();
            $table->string('product', 20)->nullable()->after('invoice_item_id');
            $table->boolean('is_legacy')->default(false)->after('product');
            $table->string('legacy_reference', 150)->nullable()->after('is_legacy');   // No. PO/invoice lama (teks bebas)
            $table->unsignedTinyInteger('contract_years')->nullable()->after('account_id'); // masa kontrak Tricefy data lama
        });

        // Isi produk untuk instalasi yang sudah ada dari item invoicenya
        DB::table('installations')->whereNotNull('invoice_item_id')->orderBy('id')->each(function ($row) {
            $product = DB::table('invoice_items')->where('id', $row->invoice_item_id)->value('product');
            DB::table('installations')->where('id', $row->id)->update(['product' => $product]);
        });

        Schema::create('service_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('installation_id')->nullable()->constrained()->nullOnDelete();
            $table->date('visited_at');
            $table->string('type', 20)->default('troubleshoot');
            $table->string('technician', 100)->nullable();
            $table->text('complaint')->nullable();
            $table->text('action_taken')->nullable();
            $table->string('result', 20)->default('selesai');
            $table->json('attachments')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_visits');

        Schema::table('installations', function (Blueprint $table) {
            $table->dropColumn(['product', 'is_legacy', 'legacy_reference', 'contract_years']);
        });
    }
};
