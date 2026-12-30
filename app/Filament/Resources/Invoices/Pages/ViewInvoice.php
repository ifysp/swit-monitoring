<?php

namespace App\Filament\Resources\Invoices\Pages;

// File: app/Filament/Resources/Invoices/Pages/ViewInvoice.php  (GANTI SELURUH ISI — versi T-12)
// Halaman ini akan dirombak di T-14 menjadi tampilan tahapan (stepper).

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Support\DocumentActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use App\Models\Invoice;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Contracts\Support\Htmlable;

class ViewInvoice extends ViewRecord
{
    use \App\Filament\Resources\Invoices\Concerns\SyncsInvoicePage;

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
