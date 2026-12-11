<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

// File: app/Filament/Resources/PurchaseOrders/Pages/CreatePurchaseOrder.php  (FILE BARU)

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchaseOrder extends CreateRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected static ?string $title = 'PO baru';

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'PO tersimpan.';
    }
}
