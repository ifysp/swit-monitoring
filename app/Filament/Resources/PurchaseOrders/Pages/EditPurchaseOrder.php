<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

// File: app/Filament/Resources/PurchaseOrders/Pages/EditPurchaseOrder.php  (FILE BARU)

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use Filament\Actions\DeleteAction;
use App\Filament\Support\SafeForceDelete;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPurchaseOrder extends EditRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('Lihat'),
            DeleteAction::make()
                ->modalDescription('PO Dipindah Ke Data Terhapus & Masih Bisa Dipulihkan.'),
            RestoreAction::make(),
            SafeForceDelete::make()
                ->modalDescription('PO Beserta Invoice, Pembayaran, Instalasi, Lisensi & Aktivasi Akan Dihapus Permanen.'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
