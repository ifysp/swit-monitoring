<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

// File: app/Filament/Resources/PurchaseOrders/Pages/ListPurchaseOrders.php  (FILE BARU)

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPurchaseOrders extends ListRecords
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('PO baru')
                ->icon('heroicon-o-plus'),
        ];
    }
}
