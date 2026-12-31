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
                ->modalDescription('Customer & Ruangannya Dipindah Ke Data Terhapus & Masih Bisa Dipulihkan.'),
            RestoreAction::make(),
            SafeForceDelete::make()
                ->modalDescription('Customer Beserta Semua Ruangan, PO, Invoice, Pembayaran, Instalasi, Lisensi, Aktivasi, Alat USG, PC & Kunjungan Akan Dihapus Permanen.'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}