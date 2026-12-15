<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

// File: app/Filament/Resources/PurchaseOrders/Pages/ViewPurchaseOrder.php  (FILE BARU)

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewPurchaseOrder extends ViewRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'PO ' . $this->getRecord()->po_number;
    }

    public function getSubheading(): ?string
    {
        $record = $this->getRecord();

        return collect([
            $record->customer?->name,
            $record->po_date?->format('d/m/Y'),
        ])->filter()->implode(' · ');
    }

    protected function getHeaderActions(): array
    {
        return [
                        \Filament\Actions\Action::make('createInvoice')
                ->label('Buat invoice')
                ->icon('heroicon-o-plus')
                ->url(fn () => \App\Filament\Resources\Invoices\InvoiceResource::getUrl('create', ['purchase_order' => $this->getRecord()->getKey()])),
            EditAction::make()->label('Ubah')->icon('heroicon-o-pencil-square'),
        ];
    }
}
