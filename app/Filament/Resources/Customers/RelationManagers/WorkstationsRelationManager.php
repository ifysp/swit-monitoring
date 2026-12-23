<?php

namespace App\Filament\Resources\Customers\RelationManagers;

// File: app/Filament/Resources/Customers/RelationManagers/WorkstationsRelationManager.php  (FILE BARU — R-01)
// Tab "PC" di detail customer: semua PC di ruangan customer ini (PC SWIT yang diserahkan & PC milik RS).
// PC ditambahkan lewat form Instalasi (PC dari stok / PC milik RS); data lengkap tetap di menu Perangkat → PC.

use App\Filament\Resources\Workstations\WorkstationResource;
use App\Filament\Support\EquipmentFields;
use App\Models\Workstation;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WorkstationsRelationManager extends RelationManager
{
    protected static string $relationship = 'workstations';

    protected static ?string $title = 'PC';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('hostname')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['room', 'drives']))
            ->columns([
                TextColumn::make('asset_code')
                    ->label('PC')
                    ->state(fn (Workstation $record) => $record->display_name)
                    ->fontFamily('mono')
                    ->weight('semibold')
                    ->description(fn (Workstation $record) => $record->serial_number ? "SN {$record->serial_number}" : null),
                TextColumn::make('ownership')->label('Kepemilikan')->badge(),
                TextColumn::make('room.name')->label('Ruangan'),
                TextColumn::make('spec')
                    ->label('Spesifikasi')
                    ->state(fn (Workstation $record) => $record->spec_summary)
                    ->description(fn (Workstation $record) => collect([$record->motherboard, $record->monitor, $record->os])->filter()->implode(' · ') ?: null)
                    ->wrap(),
                TextColumn::make('handed_over_at')->label('Diserahkan')->date('d/m/Y')->placeholder('-'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->headerActions([
                Action::make('openPcMenu')
                    ->label('Buka menu PC')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(WorkstationResource::getUrl()),
            ])
            ->recordActions([
                EquipmentFields::moveAction()->iconButton()->tooltip('Pindah ruangan'),
                EquipmentFields::historyAction()->iconButton()->tooltip('Riwayat'),
            ])
            ->emptyStateHeading('Belum ada PC di customer ini')
            ->emptyStateDescription('PC tercatat otomatis saat instalasi (pilih PC dari stok SWIT atau tambah PC milik RS).');
    }
}
