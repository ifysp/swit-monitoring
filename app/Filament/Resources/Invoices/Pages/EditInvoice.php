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

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}