<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

// Tab "Berita Acara" di detail invoice.

use App\Filament\Support\DocumentActions;
use App\Models\Invoice;
use Filament\Actions\ActionGroup;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class BeritaAcaraRelationManager extends DocumentsRelationManager
{
    protected static ?string $title = 'Berita Acara';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        /** @var Invoice $ownerRecord */
        return $ownerRecord->isBaDone() ? '✓' : null;
    }

    protected function card(): Section
    {
        return Section::make('Berita Acara')
            ->key('beritaAcaraCard')
            ->icon(Heroicon::OutlinedDocumentCheck)
            ->description(fn (Invoice $record) => $record->isBaDone() ? null : $record->baBlockedReason())
            ->afterHeader([
                DocumentActions::beritaAcara(),
                ActionGroup::make([DocumentActions::cancelBeritaAcara()]),
            ])
            ->columns(['default' => 1, 'md' => 2])
            ->schema([
                TextEntry::make('ba_date')->label('Tanggal BA')->date('d/m/Y')->placeholder('Belum'),
                TextEntry::make('ba_file')
                    ->label('File BA')
                    ->placeholder('-')
                    ->formatStateUsing(fn ($state) => $state ? 'Lihat File' : null)
                    ->url(fn (Invoice $record) => static::fileUrl($record->ba_file), shouldOpenInNewTab: true)
                    ->color('primary')
                    ->icon(Heroicon::OutlinedPaperClip),
            ]);
    }
}
