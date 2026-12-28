<?php

// File: database/migrations/2026_12_28_000100_link_invoice_items_to_po_items.php  (FILE BARU — R-04)
// Item invoice tersambung ke item PO: invoice hanya boleh menagih produk dari PO-nya,
// dan PO bisa menampilkan "Sudah Ditagih X Dari Y".

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->foreignId('purchase_order_item_id')->nullable()->after('invoice_id')
                ->constrained('purchase_order_items')->nullOnDelete();
        });

        // Sambungkan data lama: per PO, isi item PO sesuai produk sampai jumlahnya penuh
        $invoices = DB::table('invoices')->select('id', 'purchase_order_id')->orderBy('id')->get()->groupBy('purchase_order_id');

        foreach ($invoices as $poId => $poInvoices) {
            $slots = [];
            foreach (DB::table('purchase_order_items')->where('purchase_order_id', $poId)->orderBy('sort')->orderBy('id')->get() as $poItem) {
                $slots[$poItem->product][] = ['id' => $poItem->id, 'left' => max(1, (int) $poItem->quantity)];
            }

            $items = DB::table('invoice_items')->whereIn('invoice_id', $poInvoices->pluck('id'))->orderBy('invoice_id')->orderBy('sort')->orderBy('id')->get();

            foreach ($items as $item) {
                foreach ($slots[$item->product] ?? [] as $k => $slot) {
                    if ($slot['left'] > 0) {
                        DB::table('invoice_items')->where('id', $item->id)->update(['purchase_order_item_id' => $slot['id']]);
                        $slots[$item->product][$k]['left']--;
                        break;
                    }
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_order_item_id');
        });
    }
};
