<?php

namespace App\Filament\Resources\Invoices\Pages;

// File: app/Filament/Resources/Invoices/Pages/CreateInvoice.php  (FILE BARU)

use App\Enums\PaymentMethod;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\PurchaseOrder;
use Filament\Resources\Pages\CreateRecord;

class CreateInvoice extends CreateRecord
{
    protected static string $resource = InvoiceResource::class;

    protected static ?string $title = 'Tambah Invoice';

    /**
     * Jika dibuka dari halaman PO (?purchase_order=ID),
     * PO & daftar produk langsung terisi.
     */
    protected function afterFill(): void
    {
        $poId = request()->integer('purchase_order');
        $po = $poId ? PurchaseOrder::with('items')->find($poId) : null;

        if (! $po) {
            return;
        }

        $this->form->fill([
            'purchase_order_id' => $po->id,
            'invoice_date' => now()->toDateString(),
            'payment_method' => PaymentMethod::Cash->value,
        ]);

        // Repeater "items" memakai relasi: isi produk dari PO setelah form terisi (kalau tidak, akan kosong)
        $this->data['items'] = InvoiceResource::itemsFromPurchaseOrder($po);
    }

    /** Jadwal termin langsung dibuat sesuai cara bayar. */
    protected function afterCreate(): void
    {
        $this->getRecord()->generatePaymentTerms(
            (int) ($this->data['term_count'] ?? 2),
            $this->data['first_due'] ?? null,
            (int) ($this->data['interval_months'] ?? 1),
        );
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Invoice Tersimpan.';
    }
}