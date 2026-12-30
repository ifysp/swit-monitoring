<?php

namespace App\Filament\Resources\PaymentTerms;

// File: app/Filament/Resources/PaymentTerms/PaymentTermResource.php  (FILE BARU)
// Menu "Penagihan": semua termin dari semua invoice — untuk memantau jatuh tempo.
// Jadwal termin dibuat dari detail invoice.

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\PaymentTerms\Pages\ManagePaymentTerms;
use App\Filament\Support\PaymentActions;
use App\Models\Customer;
use App\Models\PaymentTerm;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PaymentTermResource extends Resource
{
    protected static ?string $model = PaymentTerm::class;

    protected static ?string $slug = 'penagihan';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;
    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';
    protected static ?string $navigationLabel = 'Penagihan';
    protected static ?string $modelLabel = 'Pembayaran';
    protected static ?string $pluralModelLabel = 'Penagihan';
    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    /** Hanya termin dari invoice yang tidak terhapus. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('invoice');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('due_date')
            ->striped()
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['invoice.purchaseOrder.customer', 'user']))
            ->columns([
                TextColumn::make('invoice.invoice_number')
                    ->label('Invoice')
                    ->fontFamily('mono')
                    ->weight('semibold')
                    ->searchable()
                    ->description(fn (PaymentTerm $record) => $record->invoice?->purchaseOrder?->customer?->name)
                    ->url(fn (PaymentTerm $record) => InvoiceResource::getUrl('view', ['record' => $record->invoice_id])),

                TextColumn::make('term_number')
                    ->label('Pembayaran')
                    ->formatStateUsing(fn ($state, PaymentTerm $record) => $record->label
                        . ($record->invoice?->payment_method === \App\Enums\PaymentMethod::Cash ? '' : ' / ' . $record->invoice?->paymentTerms()->count())),

                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date('d/m/Y')
                    ->sortable()
                    ->description(fn (PaymentTerm $record) => $record->due_info),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state) => Rupiah::format($state))
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')->formatStateUsing(fn ($state) => Rupiah::format($state))),

                TextColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn ($state) => PaymentTerm::statusLabel($state))
                    ->badge()
                    ->color(fn ($state) => PaymentTerm::statusColor($state)),

                TextColumn::make('proof_file')
                    ->label('Bukti')
                    ->formatStateUsing(fn ($state) => $state ? 'Lihat' : null)
                    ->placeholder('-')
                    ->url(fn (PaymentTerm $record) => $record->proof_url, shouldOpenInNewTab: true)
                    ->color('primary'),
            ])
            ->filters([
                SelectFilter::make('customer')
                    ->label('Customer')
                    ->searchable()
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('invoice.purchaseOrder', fn (Builder $po) => $po->where('customer_id', $data['value']))
                        : $query),
                Filter::make('due_date')
                    ->label('Jatuh Tempo')
                    ->schema([
                        DatePicker::make('from')->label('Dari')->native(false)->displayFormat('d/m/Y'),
                        DatePicker::make('until')->label('Sampai')->native(false)->displayFormat('d/m/Y'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q2, $date) => $q2->whereDate('due_date', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q2, $date) => $q2->whereDate('due_date', '<=', $date))),
            ])
            ->recordActions([
                PaymentActions::recordPayment(),
                ActionGroup::make([
                    Action::make('openInvoice')
                        ->label('Buka Invoice')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (PaymentTerm $record) => InvoiceResource::getUrl('view', ['record' => $record->invoice_id])),
                    PaymentActions::cancelPayment(),
                ]),
            ])
            ->emptyStateHeading('Belum Ada Pembayaran');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePaymentTerms::route('/'),
        ];
    }

    /** Badge merah = jumlah termin terlambat. */
    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->overdue()->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pembayaran Terlambat';
    }
}