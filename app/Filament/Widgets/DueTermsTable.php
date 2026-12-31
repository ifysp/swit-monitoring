<?php

namespace App\Filament\Widgets;

// File: app/Filament/Widgets/DueTermsTable.php  (FILE BARU)
// Termin belum dibayar yang terlambat atau jatuh tempo <= 30 hari.

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\PaymentTerms\PaymentTermResource;
use App\Models\PaymentTerm;
use App\Support\Rupiah;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class DueTermsTable extends TableWidget
{
    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Penagihan Jatuh Tempo')
            ->description('Terlambat & Jatuh Tempo 30 Hari Ke Depan')
            ->query(fn () => PaymentTerm::query()
                ->with('invoice.purchaseOrder.customer')
                ->whereHas('invoice')
                ->whereNull('paid_at')
                ->whereDate('due_date', '<=', now()->addDays(30)->toDateString())
                ->orderBy('due_date'))
            ->defaultPaginationPageOption(5)
            ->recordUrl(fn (PaymentTerm $record) => InvoiceResource::getUrl('view', ['record' => $record->invoice_id]))
            ->columns([
                TextColumn::make('invoice.purchaseOrder.customer.name')
                    ->label('Customer')
                    ->description(fn (PaymentTerm $record) => $record->invoice?->invoice_number . ' · ' . $record->label)
                    ->wrap(),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state) => Rupiah::format($state))
                    ->alignEnd(),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date('d/m/Y')
                    ->description(fn (PaymentTerm $record) => $record->due_info)
                    ->badge()
                    ->color(fn (PaymentTerm $record) => PaymentTerm::statusColor($record->status)),
            ])
            ->headerActions([
                Action::make('all')
                    ->label('Semua')
                    ->link()
                    ->url(PaymentTermResource::getUrl()),
            ])
            ->emptyStateHeading('Tidak Ada Tagihan Jatuh Tempo')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}