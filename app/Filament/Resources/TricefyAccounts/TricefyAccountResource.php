<?php

namespace App\Filament\Resources\TricefyAccounts;

// File: app/Filament/Resources/TricefyAccounts/TricefyAccountResource.php  (FILE BARU)
// Menu pemantauan akun Tricefy (data dari tabel installations, produk = Tricefy).
// Data akun diisi lewat tabel Instalasi di detail invoice.

use App\Enums\Product;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\TricefyAccounts\Pages\ManageTricefyAccounts;
use App\Filament\Support\ActivationActions;
use App\Models\Customer;
use App\Models\Installation;
use App\Models\TricefyActivation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class TricefyAccountResource extends Resource
{
    protected static ?string $model = Installation::class;

    protected static ?string $slug = 'tricefy-accounts';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCloudArrowUp;
    protected static string|UnitEnum|null $navigationGroup = 'Lapangan';
    protected static ?string $navigationLabel = 'Account Tricefy';
    protected static ?string $modelLabel = 'Account Tricefy';
    protected static ?string $pluralModelLabel = 'Account Tricefy';
    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    /** Hanya instalasi produk Tricefy. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->activeSite()
            ->where('product', Product::Tricefy->value);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['room.customer', 'invoiceItem.invoice', 'activation', 'usgUnit.usgModel', 'workstation'])
                // urut: yang paling dekat berakhir di atas, yang belum aktivasi paling atas
                ->leftJoin('tricefy_activations', 'tricefy_activations.installation_id', '=', 'installations.id')
                ->select('installations.*')
                ->orderByRaw('tricefy_activations.expires_at IS NOT NULL, tricefy_activations.expires_at ASC'))
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('room.customer.name')->weight('semibold')->searchable(),
                        TextColumn::make('room.name')->icon(Heroicon::OutlinedMapPin)->color('gray')->size('sm'),
                        TextColumn::make('installed_at')->date('d M Y')->icon(Heroicon::OutlinedCalendar)->color('gray')->size('sm'),
                    ])->grow(false)->extraAttributes(['style' => 'min-width: 14rem']),

                    Stack::make([
                        TextColumn::make('account_email')
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->weight('semibold')
                            ->copyable()
                            ->copyMessage('Email Disalin')
                            ->placeholder('Email Belum Diisi')
                            ->searchable(),
                        TextColumn::make('account_id')->prefix('ID ')->color('gray')->size('sm')->searchable(),
                        TextColumn::make('summary')->color('gray')->size('sm'),
                    ])->grow(false)->extraAttributes(['style' => 'min-width: 16rem']),

                    Stack::make([
                        TextColumn::make('usg')
                            ->state(fn (Installation $record) => $record->usgUnit
                                ? trim(($record->usgUnit->usgModel?->brand . ' ' . $record->usgUnit->usgModel?->model) . ' · SN ' . $record->usgUnit->serial_number)
                                : null)
                            ->icon(Heroicon::OutlinedSignal)
                            ->size('sm'),
                        TextColumn::make('pc')
                            ->state(fn (Installation $record) => $record->workstation
                                ? $record->workstation->display_name . ' · ' . $record->workstation->ownership?->getLabel()
                                : null)
                            ->icon(Heroicon::OutlinedComputerDesktop)
                            ->color('gray')
                            ->size('sm'),
                    ])->space(1),

                    Stack::make([
                        TextColumn::make('tricefy_status')
                            ->formatStateUsing(fn ($state) => Installation::tricefyStatusLabel($state))
                            ->badge()
                            ->color(fn ($state) => Installation::tricefyStatusColor($state)),
                        TextColumn::make('expiry')
                            ->state(fn (Installation $record) => $record->activation?->expires_at
                                ? 's/d ' . $record->activation->expires_at->format('d/m/Y') . ' · ' . ($record->activation->days_left < 0
                                    ? 'Lewat ' . abs($record->activation->days_left) . ' Hari'
                                    : 'Sisa ' . $record->activation->days_left . ' Hari')
                                : null)
                            ->color('gray')
                            ->size('xs'),
                        TextColumn::make('source')
                            ->state(fn (Installation $record) => $record->is_legacy ? 'Instalasi Lama' : $record->invoiceItem?->invoice?->invoice_number)
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->color('gray')
                            ->size('xs'),
                    ])->space(1)->grow(false)->alignment(Alignment::End)->extraAttributes(['style' => 'min-width: 11rem']),
                ])->from('md'),
            ])
            ->filters([
                SelectFilter::make('customer')
                    ->label('Customer')
                    ->searchable()
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('room', fn (Builder $room) => $room->where('customer_id', $data['value']))
                        : $query),
                SelectFilter::make('source')
                    ->label('Sumber')
                    ->options(['invoice' => 'Dari Invoice', 'lama' => 'Instalasi Lama'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'invoice' => $query->where('installations.is_legacy', false),
                        'lama' => $query->where('installations.is_legacy', true),
                        default => $query,
                    }),
            ])
            ->recordActions([
                ActivationActions::activateForInstallation(),
                ActionGroup::make([
                    ActivationActions::credentialsForInstallation(),
                    Action::make('openInvoice')
                        ->label('Buka Invoice')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->visible(fn (Installation $record) => (bool) $record->invoiceItem?->invoice_id)
                        ->url(fn (Installation $record) => $record->invoiceItem?->invoice_id
                            ? InvoiceResource::getUrl('view', ['record' => $record->invoiceItem->invoice_id])
                            : null),
                ]),
            ])
            ->emptyStateHeading('Belum Ada Account Tricefy');
    }

    /** Kondisi status (dipakai tab). */
    public static function scopeStatus(Builder $query, string $status): Builder
    {
        $today = now()->toDateString();
        $warn = now()->addDays(TricefyActivation::WARNING_DAYS)->toDateString();

        return match ($status) {
            'belum' => $query->whereDoesntHave('activation'),
            'aktif' => $query->whereHas('activation', fn (Builder $a) => $a->where('expires_at', '>', $warn)),
            'segera' => $query->whereHas('activation', fn (Builder $a) => $a->whereBetween('expires_at', [$today, $warn])),
            'berakhir' => $query->whereHas('activation', fn (Builder $a) => $a->where('expires_at', '<', $today)),
            default => $query,
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTricefyAccounts::route('/'),
        ];
    }

    /** Badge = belum aktivasi + segera berakhir + sudah berakhir. */
    public static function getNavigationBadge(): ?string
    {
        $warn = now()->addDays(TricefyActivation::WARNING_DAYS)->toDateString();

        $count = static::getEloquentQuery()
            ->where(fn (Builder $w) => $w
                ->whereDoesntHave('activation')
                ->orWhereHas('activation', fn (Builder $a) => $a->where('expires_at', '<=', $warn)))
            ->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Belum Aktivasi / Segera Berakhir / Sudah Berakhir';
    }
}