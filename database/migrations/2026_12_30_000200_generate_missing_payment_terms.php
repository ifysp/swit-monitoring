<?php

// Sekali jalan: invoice lama yang belum punya jadwal termin dibuatkan otomatis
// (Cash = 1 termin, Cicilan = 2 termin dibagi rata, jatuh tempo 30 hari setelah tanggal invoice).

use App\Models\Invoice;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Invoice::query()
            ->whereDoesntHave('paymentTerms')
            ->get()
            ->each(fn (Invoice $invoice) => $invoice->generatePaymentTerms(2));
    }

    public function down(): void
    {
        //
    }
};
