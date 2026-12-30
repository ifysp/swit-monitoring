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
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['invoice.purchaseOrder.customer', 'user']))
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('invoice.purchaseOrder.customer.name')->weight('semibold'),
                        TextColumn::make('invoice.invoice_number')
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->color('gray')
                            ->size('sm')
                            ->searchable()
                            ->url(fn (PaymentTerm $record) => InvoiceResource::getUrl('view', ['record' => $record->invoice_id])),
                    ])->grow(false)->extraAttributes(['style' => 'min-width: 14rem']),

                    Stack::make([
                        TextColumn::make('term_number')
                            ->weight('semibold')
                            ->formatStateUsing(fn ($state, PaymentTerm $record) => $record->label
                                . ($record->invoice?->payment_method === \App\Enums\PaymentMethod::Cash ? '' : ' / ' . $record->invoice?->paymentTerms()->count())
                                . ' · ' . Rupiah::format($record->amount)),
                        TextColumn::make('due_date')
                            ->icon(fn (PaymentTerm $record) => $record->isPaid() ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedCalendar)
                            ->formatStateUsing(fn ($state, PaymentTerm $record) => $record->isPaid()
                                ? 'Dibayar ' . $record->paid_at?->format('d/m/Y')
                                : $record->due_date?->format('d/m/Y') . ' · ' . $record->due_info)
                            ->color(fn (PaymentTerm $record) => $record->status === 'terlambat' ? 'danger' : 'gray')
                            ->size('sm'),
                    ])->space(1),

                    TextColumn::make('status')
                        ->formatStateUsing(fn ($state) => PaymentTerm::statusLabel($state))
                        ->badge()
                        ->color(fn ($state) => PaymentTerm::statusColor($state))
                        ->grow(false)
                        ->alignEnd(),
                ])->from('md'),
            ])
            ->recordClasses(fn (PaymentTerm $record) => $record->status === 'terlambat' ? 'swit-row-followup' : null)
            // Total nominal sesuai tab, pencarian & filter yang aktif
            ->description(fn ($livewire) => 'Total ' . Rupiah::format((int) $livewire->getFilteredTableQuery()->sum('amount')))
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
                    Action::make('proof')
                        ->label('Lihat Bukti Bayar')
                        ->icon(Heroicon::OutlinedPaperClip)
                        ->visible(fn (PaymentTerm $record) => filled($record->proof_file))
                        ->url(fn (PaymentTerm $record) => $record->proof_url, shouldOpenInNewTab: true),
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