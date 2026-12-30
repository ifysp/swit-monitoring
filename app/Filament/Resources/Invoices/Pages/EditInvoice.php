<?php

namespace App\Filament\Resources\Invoices\Pages;

// File: app/Filament/Resources/Invoices/Pages/EditInvoice.php  (FILE BARU)
// Catatan: penguncian data invoice setelah instalasi dimulai ditambahkan di T-09.

use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Actions\DeleteAction;
use App\Filament\Support\SafeForceDelete;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditInvoice extends EditRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('Lihat'),
            DeleteAction::make()
                ->modalDescription('Invoice dipindah ke "Data terhapus" dan masih bisa dipulihkan.'),
            RestoreAction::make(),
            SafeForceDelete::make()
                ->modalDescription('PERMANEN: invoice ini beserta item, termin pembayaran, instalasi, lisensi & aktivasinya akan dihapus dan tidak bisa dikembalikan.'),
        ];
    }

    /** Isian jadwal saat form dibuka — untuk tahu apakah admin mengubahnya. */
    public array $scheduleSnapshot = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $terms = $this->getRecord()->paymentTerms()->orderBy('term_number')->get();
        $first = $terms->first()?->due_date;
        $second = $terms->get(1)?->due_date;

        $data['term_count'] = max(2, $terms->count());
        $data['first_due'] = $first?->toDateString() ?? ($this->getRecord()->invoice_date ?? now())->copy()->addDays(30)->toDateString();
        $data['interval_months'] = ($first && $second) ? max(1, (int) round($first->diffInMonths($second))) : 1;

        $this->scheduleSnapshot = [
            'method' => $data['payment_method'] instanceof \BackedEnum ? $data['payment_method']->value : $data['payment_method'],
            'price' => (int) $this->getRecord()->final_price,
            'count' => $data['term_count'],
            'first_due' => $data['first_due'],
            'interval' => $data['interval_months'],
            'has_terms' => $terms->isNotEmpty(),
        ];

        return $data;
    }

    /** Cara bayar / harga / jumlah termin / jatuh tempo diubah → jadwal termin dibuat ulang otomatis. */
    protected function afterSave(): void
    {
        $record = $this->getRecord();
        $now = [
            'method' => $record->payment_method?->value,
            'price' => (int) $record->final_price,
            'count' => (int) ($this->data['term_count'] ?? 2),
            'first_due' => filled($this->data['first_due'] ?? null) ? \Illuminate\Support\Carbon::parse($this->data['first_due'])->toDateString() : null,
            'interval' => (int) ($this->data['interval_months'] ?? 1),
        ];
        $old = $this->scheduleSnapshot;
        $isCash = $now['method'] === \App\Enums\PaymentMethod::Cash->value;

        $changed = ! ($old['has_terms'] ?? false)
            || $now['method'] !== ($old['method'] ?? null)
            || $now['price'] !== ($old['price'] ?? null)
            || $now['first_due'] !== ($old['first_due'] ?? null)
            || (! $isCash && ($now['count'] !== (int) ($old['count'] ?? 0) || $now['interval'] !== (int) ($old['interval'] ?? 0)));

        if ($changed && ! $record->hasPayments()) {
            $record->generatePaymentTerms($now['count'], $now['first_due'], $now['interval']);
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}