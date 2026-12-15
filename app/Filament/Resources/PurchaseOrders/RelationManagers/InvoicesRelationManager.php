<?php

namespace App\Filament\Resources\PurchaseOrders\RelationManagers;

// File: app/Filament/Resources/PurchaseOrders/RelationManagers/InvoicesRelationManager.php  (FILE BARU — buat folder RelationManagers)
// Tabel "Invoice" di halaman detail PO (1 PO bisa banyak invoice).

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use App\Support\Rupiah;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $title = 'Invoice';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('invoice_number')
            ->defaultSort('invoice_date', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('items'))
            ->recordUrl(fn (Invoice $record) => InvoiceResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('No. invoice')
                    ->fontFamily('mono')
                    ->weight('semibold')
                    ->description(fn (Invoice $record) => $record->invoice_date?->format('d/m/Y')),
                TextColumn::make('items.product')->label('Produk')->badge(),
                TextColumn::make('final_price')
                    ->label('Harga final')
                    ->formatStateUsing(fn ($state) => Rupiah::format($state))
                    ->alignEnd(),
                TextColumn::make('payment_method')->label('Bayar')->badge(),
            ])
            ->headerActions([
                Action::make('createInvoice')
                    ->label('Buat invoice')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn () => InvoiceResource::getUrl('create', ['purchase_order' => $this->getOwnerRecord()->getKey()])),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Buka')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Invoice $record) => InvoiceResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('Belum ada invoice')
            ->emptyStateDescription('Klik "Buat invoice" — produk dari PO akan terisi otomatis.');
    }
}