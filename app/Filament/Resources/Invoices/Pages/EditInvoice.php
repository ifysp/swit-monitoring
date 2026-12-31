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
                ->modalDescription('Invoice Dipindah Ke Data Terhapus & Masih Bisa Dipulihkan.'),
            RestoreAction::make(),
            SafeForceDelete::make()
                ->modalDescription('Invoice Beserta Item, Jadwal Pembayaran, Instalasi, Lisensi & Aktivasi Akan Dihapus Permanen.'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}