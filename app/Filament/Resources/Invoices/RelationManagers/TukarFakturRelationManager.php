<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

// Tab "Tukar Faktur" di detail invoice.

use App\Filament\Support\DocumentActions;
use App\Models\Invoice;
use Filament\Actions\ActionGroup;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class TukarFakturRelationManager extends DocumentsRelationManager
{
    protected static ?string $title = 'Tukar Faktur';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        /** @var Invoice $ownerRecord */
        return $ownerRecord->isFakturDone() ? '✓' : null;
    }

    protected function card(): Section
    {
        return Section::make('Tukar Faktur')
            ->key('tukarFakturCard')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->description(fn (Invoice $record) => $record->isFakturDone() ? null : $record->fakturBlockedReason())
            ->afterHeader([
                DocumentActions::tukarFaktur(),
                ActionGroup::make([DocumentActions::cancelTukarFaktur()]),
            ])
            ->columns(['default' => 1, 'md' => 3])
            ->schema([
                TextEntry::make('faktur_date')->label('Tanggal Tukar Faktur')->date('d/m/Y')->placeholder('Belum'),
                TextEntry::make('faktur_receipt_file')
                    ->label('Tanda Terima')
                    ->placeholder('-')
                    ->formatStateUsing(fn ($state) => $state ? 'Lihat File' : null)
                    ->url(fn (Invoice $record) => static::fileUrl($record->faktur_receipt_file), shouldOpenInNewTab: true)
                    ->color('primary')
                    ->icon(Heroicon::OutlinedPaperClip),
                TextEntry::make('tax_invoice_number')
                    ->label('No. Faktur Pajak')
                    ->placeholder('-')
                    ->fontFamily('mono')
                    ->url(fn (Invoice $record) => static::fileUrl($record->tax_invoice_file), shouldOpenInNewTab: true),
            ]);
    }
}
