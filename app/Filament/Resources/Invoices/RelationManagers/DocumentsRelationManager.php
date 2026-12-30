<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

// Dasar tab Berita Acara & tab Tukar Faktur di detail invoice (bukan tabel: 1 kartu + tombol isi).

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

abstract class DocumentsRelationManager extends RelationManager
{
    use \App\Filament\Resources\Invoices\Concerns\SyncsInvoicePage;

    protected static string $relationship = 'items';

    abstract protected function card(): Section;

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return 'success';
    }

    public function table(Table $table): Table
    {
        return $table;
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->record($this->getOwnerRecord())
            ->components([
                $this->card(),
                \Filament\Schemas\Components\View::make('filament.action-modals'),
            ]);
    }

    protected static function fileUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }
}
