<?php

namespace App\Filament\Resources\ViewpointInstallations;

// Menu "ViewPoint": daftar semua instalasi ViewPoint 6 (dari invoice & data lama)
// lengkap dengan lokasi, Site ID, USG, PC, dan status lisensinya.

use App\Enums\LicenseType;
use App\Enums\Product;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\ViewpointInstallations\Pages\ManageViewpointInstallations;
use App\Filament\Support\LicenseActions;
use App\Models\Customer;
use App\Models\Installation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Resource;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ViewpointInstallationResource extends Resource
{
    protected static ?string $model = Installation::class;

    protected static ?string $slug = 'viewpoint';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static string|UnitEnum|null $navigationGroup = 'Lapangan';

    protected static ?string $navigationLabel = 'ViewPoint';

    protected static ?string $modelLabel = 'Instalasi ViewPoint';

    protected static ?string $pluralModelLabel = 'ViewPoint';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('product', Product::Viewpoint->value)
            ->with(['room.customer', 'usgUnit.usgModel', 'workstation', 'deliveredWorkstation', 'activeLicense', 'invoiceItem.invoice']);
    }

    /** Badge sidebar: instalasi yang belum punya lisensi / masih sementara. */
    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()
            ->where(fn ($query) => $query->whereDoesntHave('activeLicense')
                ->orWhereHas('activeLicense', fn ($query) => $query->where('type', LicenseType::Temporary->value)))
            ->count();

        return $count ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('installed_at', 'desc')
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('room.customer.name')
                            ->weight('semibold')
                            ->searchable(),
                        TextColumn::make('room.name')
                            ->icon(Heroicon::OutlinedMapPin)
                            ->color('gray')
                            ->size('sm'),
                        TextColumn::make('installed_at')
                            ->date('d M Y')
                            ->icon(Heroicon::OutlinedCalendar)
                            ->color('gray')
                            ->size('sm'),
                    ])->grow(false)->extraAttributes(['style' => 'min-width: 14rem']),

                    Stack::make([
                        TextColumn::make('site_id')
                            ->prefix('Site ID ')
                            ->fontFamily('mono')
                            ->weight('semibold')
                            ->placeholder('Site ID Belum Diisi')
                            ->searchable(),
                        TextColumn::make('app_version')
                            ->prefix('Versi ')
                            ->color('gray')
                            ->size('sm'),
                    ])->grow(false)->extraAttributes(['style' => 'min-width: 11rem']),

                    Stack::make([
                        TextColumn::make('usg')
                            ->state(fn (Installation $record) => $record->usgUnit
                                ? trim(($record->usgUnit->usgModel?->brand . ' ' . $record->usgUnit->usgModel?->model) . ' · SN ' . $record->usgUnit->serial_number)
                                : null)
                            ->icon(Heroicon::OutlinedSignal)
                            ->size('sm'),
                        TextColumn::make('pc')
                            ->state(function (Installation $record) {
                                $pc = $record->workstation;
                                if (! $pc) {
                                    return null;
                                }
                                $swap = $record->delivered_workstation_id && $record->delivered_workstation_id !== $pc->id
                                    ? ' ⇄ ' . ($record->deliveredWorkstation?->asset_code ?: $record->deliveredWorkstation?->display_name)
                                    : '';

                                return $pc->display_name . $swap . ' · ' . $pc->ownership?->getLabel();
                            })
                            ->icon(Heroicon::OutlinedComputerDesktop)
                            ->color('gray')
                            ->size('sm'),
                    ])->space(1),

                    Stack::make([
                        TextColumn::make('license_status')
                            ->state(fn (Installation $record) => $record->activeLicense?->type?->getLabel() ?? 'Belum Ada Lisensi')
                            ->badge()
                            ->color(fn (Installation $record) => match ($record->activeLicense?->type) {
                                LicenseType::Final => 'success',
                                LicenseType::Temporary => 'warning',
                                default => 'danger',
                            }),
                        TextColumn::make('license_until')
                            ->state(fn (Installation $record) => $record->activeLicense?->valid_until?->format('d/m/Y'))
                            ->prefix('s/d ')
                            ->color('gray')
                            ->size('xs'),
                        TextColumn::make('source')
                            ->state(fn (Installation $record) => $record->is_legacy ? 'Instalasi Lama' : $record->invoiceItem?->invoice?->invoice_number)
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->color('gray')
                            ->size('xs'),
                    ])->space(1)->grow(false)->alignment(Alignment::End)->extraAttributes(['style' => 'min-width: 9rem']),
                ])->from('md'),
            ])
            ->filters([
                SelectFilter::make('customer')
                    ->label('Customer')
                    ->searchable()
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null,
                        fn ($query, $id) => $query->whereHas('room', fn ($query) => $query->where('customer_id', $id)))),
                SelectFilter::make('source')
                    ->label('Sumber')
                    ->options(['invoice' => 'Dari Invoice', 'lama' => 'Instalasi Lama'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'invoice' => $query->where('is_legacy', false),
                        'lama' => $query->where('is_legacy', true),
                        default => $query,
                    }),
            ])
            ->recordActions([
                LicenseActions::uploadForInstallation(),
                ActionGroup::make([
                    LicenseActions::downloadForInstallation(),
                    LicenseActions::historyForInstallation(),
                    Action::make('openInvoice')
                        ->label('Buka Invoice')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->visible(fn (Installation $record) => (bool) $record->invoiceItem?->invoice_id)
                        ->url(fn (Installation $record) => $record->invoiceItem?->invoice_id
                            ? InvoiceResource::getUrl('view', ['record' => $record->invoiceItem->invoice_id])
                            : null),
                ]),
            ])
            ->emptyStateHeading('Belum Ada Instalasi ViewPoint');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageViewpointInstallations::route('/'),
        ];
    }
}
