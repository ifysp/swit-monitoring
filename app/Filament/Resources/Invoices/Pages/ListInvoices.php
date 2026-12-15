<?php

namespace App\Filament\Resources\Invoices\Pages;

// File: app/Filament/Resources/Invoices/Pages/ListInvoices.php  (FILE BARU)

use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Invoice baru')
                ->icon('heroicon-o-plus'),
        ];
    }
}
