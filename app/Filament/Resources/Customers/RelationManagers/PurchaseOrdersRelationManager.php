<?php

namespace App\Filament\Resources\Customers\RelationManagers;

// File: app/Filament/Resources/Customers/RelationManagers/PurchaseOrdersRelationManager.php  (FILE BARU)
// Tabel "Purchase Order" di halaman detail customer. Tambah/ubah PO dibuka di halaman PO.

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PurchaseOrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'purchaseOrders';

    protected static ?string $title = 'Purchase Order';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('po_number')
            ->defaultSort('po_date', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('items'))
            ->recordUrl(fn (PurchaseOrder $record) => PurchaseOrderResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('po_number')
                    ->label('No. PO')
                    ->fontFamily('mono')
                    ->weight('semibold')
                    ->searchable(),
                TextColumn::make('po_date')->label('Tanggal')->date('d/m/Y')->sortable(),
                TextColumn::make('items.product')->label('Produk')->badge(),
                                TextColumn::make('invoices_count')
                    ->label('Invoice')
                    ->counts('invoices')
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'gray')
                    ->alignCenter(),
            ])
            ->headerActions([
                Action::make('createPo')
                    ->label('PO baru')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn () => PurchaseOrderResource::getUrl('create', ['customer' => $this->getOwnerRecord()->getKey()])),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Buka')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (PurchaseOrder $record) => PurchaseOrderResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('Belum ada PO')
            ->emptyStateDescription('Klik "PO baru" untuk mencatat PO customer ini.');
    }
}
