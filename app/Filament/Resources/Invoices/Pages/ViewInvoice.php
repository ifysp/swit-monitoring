<?php

namespace App\Filament\Resources\Invoices\Pages;

// File: app/Filament/Resources/Invoices/Pages/ViewInvoice.php  (FILE BARU)
// Halaman ini akan dirombak di T-14 menjadi tampilan tahapan (stepper).

use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Invoice ' . $this->getRecord()->invoice_number;
    }

    public function getSubheading(): ?string
    {
        $record = $this->getRecord();

        return collect([
            'PO ' . $record->purchaseOrder?->po_number,
            $record->purchaseOrder?->customer?->name,
            $record->invoice_date?->format('d/m/Y'),
        ])->filter()->implode(' · ');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Ubah')->icon('heroicon-o-pencil-square'),
        ];
    }
}