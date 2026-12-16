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
    protected static ?string $navigationLabel = 'Akun Tricefy';
    protected static ?string $modelLabel = 'akun Tricefy';
    protected static ?string $pluralModelLabel = 'Akun Tricefy';
    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    /** Hanya instalasi produk Tricefy. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('invoiceItem', fn (Builder $item) => $item->where('product', Product::Tricefy->value));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->striped()
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['room.customer', 'invoiceItem.invoice', 'activation', 'usgUnit'])
                // urut: yang paling dekat berakhir di atas, yang belum aktivasi paling atas
                ->leftJoin('tricefy_activations', 'tricefy_activations.installation_id', '=', 'installations.id')
                ->select('installations.*')
                ->orderByRaw('tricefy_activations.expires_at IS NOT NULL, tricefy_activations.expires_at ASC'))
            ->columns([
                TextColumn::make('room.customer.name')
                    ->label('Customer')
                    ->description(fn (Installation $record) => $record->room?->name)
                    ->wrap(),

                TextColumn::make('account_email')
                    ->label('Akun')
                    ->copyable()
                    ->copyMessage('Email disalin')
                    ->searchable()
                    ->description(fn (Installation $record) => $record->account_id ? "ID {$record->account_id}" : null),

                TextColumn::make('invoiceItem.summary')
                    ->label('Paket')
                    ->description(fn (Installation $record) => 'USG ' . ($record->usgUnit?->serial_number ?? '-')),

                TextColumn::make('activation.activated_at')
                    ->label('Aktif sejak')
                    ->date('d/m/Y')
                    ->placeholder('-'),

                TextColumn::make('activation.expires_at')
                    ->label('Berakhir')
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->description(fn (Installation $record) => match (true) {
                        ! $record->activation => null,
                        $record->activation->days_left < 0 => 'lewat ' . abs($record->activation->days_left) . ' hari',
                        default => 'sisa ' . $record->activation->days_left . ' hari',
                    }),

                TextColumn::make('tricefy_status')
                    ->label('Status')
                    ->formatStateUsing(fn ($state) => Installation::tricefyStatusLabel($state))
                    ->badge()
                    ->color(fn ($state) => Installation::tricefyStatusColor($state)),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'belum' => 'Belum aktivasi',
                        'aktif' => 'Aktif',
                        'segera' => 'Segera berakhir (≤ ' . TricefyActivation::WARNING_DAYS . ' hari)',
                        'berakhir' => 'Berakhir',
                    ])
                    ->query(function (Builder $query, array $data) {
                        $today = now()->toDateString();
                        $warn = now()->addDays(TricefyActivation::WARNING_DAYS)->toDateString();

                        return match ($data['value'] ?? null) {
                            'belum' => $query->whereDoesntHave('activation'),
                            'aktif' => $query->whereHas('activation', fn (Builder $a) => $a->where('expires_at', '>', $warn)),
                            'segera' => $query->whereHas('activation', fn (Builder $a) => $a->whereBetween('expires_at', [$today, $warn])),
                            'berakhir' => $query->whereHas('activation', fn (Builder $a) => $a->where('expires_at', '<', $today)),
                            default => $query,
                        };
                    }),
                SelectFilter::make('customer')
                    ->label('Customer')
                    ->searchable()
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('room', fn (Builder $room) => $room->where('customer_id', $data['value']))
                        : $query),
            ])
            ->recordActions([
                ActivationActions::activateForInstallation(),
                ActivationActions::credentialsForInstallation(),
                Action::make('openInvoice')
                    ->label('Invoice')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (Installation $record) => $record->invoiceItem?->invoice_id
                        ? InvoiceResource::getUrl('view', ['record' => $record->invoiceItem->invoice_id])
                        : null),
            ])
            ->emptyStateHeading('Belum ada akun Tricefy')
            ->emptyStateDescription('Akun Tricefy muncul di sini setelah instalasi Tricefy diisi di detail invoice.');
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
        return 'Belum aktivasi / segera berakhir / sudah berakhir';
    }
}