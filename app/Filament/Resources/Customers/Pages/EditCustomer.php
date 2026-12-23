<?php

namespace App\Filament\Resources\Customers\Pages;

// File: app/Filament/Resources/Customers/Pages/EditCustomer.php  (FILE BARU)

use App\Filament\Resources\Customers\CustomerResource;
use Filament\Actions\DeleteAction;
use App\Filament\Support\SafeForceDelete;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('Lihat'),
            DeleteAction::make()
                ->modalDescription('Customer & semua ruangannya akan dipindah ke "Data terhapus" dan masih bisa dipulihkan.'),
            RestoreAction::make(),
            SafeForceDelete::make()
                ->modalDescription('PERMANEN: customer ini beserta SEMUA ruangan, PO, invoice, pembayaran, instalasi, lisensi, aktivasi, alat USG, PC & catatan kunjungannya akan dihapus dan tidak bisa dikembalikan.'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}