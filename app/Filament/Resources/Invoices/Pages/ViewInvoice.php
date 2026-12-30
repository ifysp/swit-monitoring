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

    /** Urutan halaman: data invoice → tab Instalasi / Penagihan → Berita Acara & Tukar Faktur. */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getInfolistContentComponent(),
            $this->getRelationManagersContentComponent(),
            EmbeddedSchema::make('documents'),
        ]);
    }

    public function documents(Schema $schema): Schema
    {
        $file = fn (?string $path) => $path ? Storage::disk('public')->url($path) : null;

        return $schema
            ->record($this->getRecord())
            ->components([
                Grid::make(['default' => 1, 'lg' => 2])->schema([
                    Section::make('Berita Acara')
                        ->icon(Heroicon::OutlinedDocumentCheck)
                        ->description(fn (Invoice $record) => $record->isBaDone() ? null : $record->baBlockedReason())
                        ->afterHeader([
                            DocumentActions::beritaAcara(),
                            ActionGroup::make([DocumentActions::cancelBeritaAcara()]),
                        ])
                        ->columns(2)
                        ->schema([
                            TextEntry::make('ba_date')->label('Tanggal BA')->date('d/m/Y')->placeholder('Belum'),
                            TextEntry::make('ba_file')
                                ->label('File BA')
                                ->placeholder('-')
                                ->formatStateUsing(fn ($state) => $state ? 'Lihat File' : null)
                                ->url(fn (Invoice $record) => $file($record->ba_file), shouldOpenInNewTab: true)
                                ->color('primary')
                                ->icon(Heroicon::OutlinedPaperClip),
                        ]),

                    Section::make('Tukar Faktur')
                        ->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->description(fn (Invoice $record) => $record->isFakturDone() ? null : $record->fakturBlockedReason())
                        ->afterHeader([
                            DocumentActions::tukarFaktur(),
                            ActionGroup::make([DocumentActions::cancelTukarFaktur()]),
                        ])
                        ->columns(2)
                        ->schema([
                            TextEntry::make('faktur_date')->label('Tanggal Tukar Faktur')->date('d/m/Y')->placeholder('Belum'),
                            TextEntry::make('faktur_receipt_file')
                                ->label('Tanda Terima')
                                ->placeholder('-')
                                ->formatStateUsing(fn ($state) => $state ? 'Lihat File' : null)
                                ->url(fn (Invoice $record) => $file($record->faktur_receipt_file), shouldOpenInNewTab: true)
                                ->color('primary')
                                ->icon(Heroicon::OutlinedPaperClip),
                            TextEntry::make('tax_invoice_number')
                                ->label('No. Faktur Pajak')
                                ->placeholder('-')
                                ->fontFamily('mono')
                                ->url(fn (Invoice $record) => $file($record->tax_invoice_file), shouldOpenInNewTab: true)
                                ->columnSpanFull(),
                        ]),
                ]),
            ]);
    }
}