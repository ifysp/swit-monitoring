<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

// Tab "Berita Acara & Tukar Faktur" di detail invoice (di antara tab Instalasi & Penagihan).
// Bukan tabel: isinya 2 kartu dengan tombol isi masing-masing.

use App\Filament\Support\DocumentActions;
use App\Models\Invoice;
use Filament\Actions\ActionGroup;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Berita Acara & Tukar Faktur';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        /** @var Invoice $ownerRecord */
        return ($ownerRecord->isBaDone() ? 1 : 0) + ($ownerRecord->isFakturDone() ? 1 : 0) . '/2';
    }

    public function table(Table $table): Table
    {
        return $table;
    }

    public function content(Schema $schema): Schema
    {
        $file = fn (?string $path) => $path ? Storage::disk('public')->url($path) : null;

        return $schema
            ->record($this->getOwnerRecord())
            ->components([
                Grid::make(['default' => 1, 'lg' => 2])->schema([
                    Section::make('Berita Acara')
                        ->key('beritaAcaraCard')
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
                        ->key('tukarFakturCard')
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
                \Filament\Schemas\Components\View::make('filament.action-modals'),
            ]);
    }
}
