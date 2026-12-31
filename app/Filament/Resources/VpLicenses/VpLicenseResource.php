<?php

namespace App\Filament\Resources\VpLicenses;

// File: app/Filament/Resources/VpLicenses/VpLicenseResource.php  (FILE BARU)
// Menu pemantauan semua lisensi ViewPoint (terutama yang masih SEMENTARA).
// Upload lisensi pertama dilakukan di tabel Instalasi pada detail invoice.

use App\Enums\LicenseType;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\VpLicenses\Pages\ManageVpLicenses;
use App\Filament\Support\LicenseActions;
use App\Models\Customer;
use App\Models\VpLicense;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class VpLicenseResource extends Resource
{
    protected static ?string $model = VpLicense::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;
    protected static string|UnitEnum|null $navigationGroup = 'Lapangan';
    protected static ?string $navigationLabel = 'ViewPoint';
    protected static ?string $modelLabel = 'lisensi';
    protected static ?string $pluralModelLabel = 'ViewPoint';
    protected static ?int $navigationSort = 2;

    // Digantikan menu "ViewPoint" (daftar instalasi); halaman ini tetap ada untuk riwayat semua lisensi.
    protected static bool $shouldRegisterNavigation = false;

    public static function canCreate(): bool
    {
        return false; // upload dari tabel Instalasi di detail invoice
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('issued_at', 'desc')
            ->striped()
            ->modifyQueryUsing(fn (Builder $query) => $query->activeSite()->with([
                'installation.room.customer',
                'installation.invoiceItem.invoice',
            ]))
            ->columns([
                TextColumn::make('installation.room.customer.name')
                    ->label('Customer')
                    ->description(fn (VpLicense $record) => $record->installation?->room?->name)
                    ->wrap(),

                TextColumn::make('installation.site_id')
                    ->label('Site ID')
                    ->fontFamily('mono')
                    ->searchable(),

                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->description(fn (VpLicense $record) => $record->type === LicenseType::Temporary
                        ? "Pinjam dari {$record->source_site_id}"
                        : null),

                TextColumn::make('issued_at')
                    ->label('Dipasang')
                    ->date('d/m/Y')
                    ->sortable()
                    ->description(fn (VpLicense $record) => $record->type === LicenseType::Temporary && $record->is_active
                        ? $record->days_active . ' hari menunggu lisensi asli'
                        : null),

                TextColumn::make('valid_until')->label('Berlaku Sampai')->date('d/m/Y')->placeholder('-'),

                TextColumn::make('original_name')
                    ->label('File')
                    ->placeholder('Unduh')
                    ->limit(25)
                    ->url(fn (VpLicense $record) => $record->download_url)
                    ->color('primary')
                    ->icon(Heroicon::OutlinedArrowDownTray),

                TextColumn::make('is_active')
                    ->label('Status')
                    ->formatStateUsing(fn ($state) => $state ? 'Aktif' : 'Diganti')
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'gray'),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->trueLabel('Aktif')
                    ->falseLabel('Diganti (riwayat)')
                    ->default(true),
                SelectFilter::make('type')->label('Jenis')->options(LicenseType::class),
                SelectFilter::make('customer')
                    ->label('Customer')
                    ->searchable()
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('installation.room', fn (Builder $room) => $room->where('customer_id', $data['value']))
                        : $query),
            ])
            ->recordActions([
                LicenseActions::replaceWithFinal(),
                \Filament\Actions\ActionGroup::make([
                    Action::make('openInvoice')
                        ->label('Buka Invoice')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->visible(fn (VpLicense $record) => (bool) $record->installation?->invoiceItem?->invoice_id)
                        ->url(fn (VpLicense $record) => $record->installation?->invoiceItem?->invoice_id
                            ? InvoiceResource::getUrl('view', ['record' => $record->installation->invoiceItem->invoice_id])
                            : null),
                    Action::make('download')
                        ->label('Download Lisensi')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->visible(fn (VpLicense $record) => filled($record->file_path))
                        ->url(fn (VpLicense $record) => $record->download_url),
                ]),
            ])
            ->emptyStateHeading('Belum Ada Lisensi');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageVpLicenses::route('/'),
        ];
    }

    /** Badge kuning = jumlah lisensi SEMENTARA yang masih aktif. */
    public static function getNavigationBadge(): ?string
    {
        $count = VpLicense::query()->activeSite()
            ->where('is_active', true)
            ->where('type', LicenseType::Temporary->value)
            ->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Lisensi Sementara Yang Menunggu Lisensi Asli';
    }
}