<?php

namespace App\Filament\Widgets;

// File: app/Filament/Widgets/RunningInvoicesTable.php  (FILE BARU)
// Invoice yang belum CLEAR beserta progres tahapnya.

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RunningInvoicesTable extends TableWidget
{
    protected static ?int $sort = 5;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Invoice berjalan')
            ->description('Belum clear, urut dari yang paling lama')
            ->query(fn () => Invoice::query()
                ->with('purchaseOrder.customer')
                // belum clear = belum ada jadwal, atau masih ada termin belum lunas
                ->where(fn (Builder $w) => $w
                    ->whereDoesntHave('paymentTerms')
                    ->orWhereHas('paymentTerms', fn (Builder $t) => $t->whereNull('paid_at')))
                ->orderBy('invoice_date'))
            ->defaultPaginationPageOption(5)
            ->recordUrl(fn (Invoice $record) => InvoiceResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('purchaseOrder.customer.name')
                    ->label('Customer')
                    ->description(fn (Invoice $record) => $record->invoice_number . ' · ' . $record->invoice_date?->format('d/m/Y'))
                    ->wrap(),
                TextColumn::make('progress')
                    ->label('Progres')
                    ->state(fn (Invoice $record) => $record->progressPercent())
                    ->formatStateUsing(fn ($state) => $state . '%')
                    ->badge()
                    ->color(fn ($state) => $state >= 50 ? 'info' : 'warning')
                    ->description(fn (Invoice $record) => 'Tahap: ' . ($record->currentStage()['label'] ?? 'Selesai')),
            ])
            ->headerActions([
                Action::make('all')
                    ->label('Semua')
                    ->link()
                    ->url(InvoiceResource::getUrl()),
            ])
            ->emptyStateHeading('Tidak ada invoice berjalan')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}