<?php

namespace App\Filament\Widgets;

// File: app/Filament/Widgets/TemporaryLicensesTable.php  (FILE BARU)
// Lisensi ViewPoint SEMENTARA yang masih aktif (menunggu lisensi asli dari principal).

use App\Enums\LicenseType;
use App\Filament\Resources\VpLicenses\VpLicenseResource;
use App\Models\VpLicense;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TemporaryLicensesTable extends TableWidget
{
    protected static ?int $sort = 6;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Lisensi ViewPoint sementara')
            ->description('Menunggu lisensi asli dari principal')
            ->query(fn () => VpLicense::query()->activeSite()
                ->with('installation.room.customer')
                ->where('is_active', true)
                ->where('type', LicenseType::Temporary->value)
                ->orderBy('issued_at'))
            ->defaultPaginationPageOption(5)
            ->recordUrl(fn () => VpLicenseResource::getUrl())
            ->columns([
                TextColumn::make('installation.room.customer.name')
                    ->label('Customer')
                    ->description(fn (VpLicense $record) => 'Site ' . $record->installation?->site_id)
                    ->wrap(),
                TextColumn::make('source_site_id')
                    ->label('Pinjam dari')
                    ->fontFamily('mono'),
                TextColumn::make('issued_at')
                    ->label('Menunggu')
                    ->formatStateUsing(fn (VpLicense $record) => $record->days_active . ' hari')
                    ->badge()
                    ->color(fn (VpLicense $record) => $record->days_active > 30 ? 'danger' : 'warning'),
            ])
            ->headerActions([
                Action::make('all')
                    ->label('Semua')
                    ->link()
                    ->url(VpLicenseResource::getUrl()),
            ])
            ->emptyStateHeading('Tidak ada lisensi sementara')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}