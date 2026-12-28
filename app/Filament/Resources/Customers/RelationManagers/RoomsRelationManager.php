<?php

namespace App\Filament\Resources\Customers\RelationManagers;

// File: app/Filament/Resources/Customers/RelationManagers/RoomsRelationManager.php  (GANTI SELURUH ISI — versi T-06)
// Tabel "Ruangan" yang tampil di halaman detail & ubah customer.

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use App\Filament\Support\SafeForceDelete;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Models\Room;
use Illuminate\Validation\Rules\Unique;

class RoomsRelationManager extends RelationManager
{
    protected static string $relationship = 'rooms';

    protected static ?string $title = 'Ruangan';
    protected static ?string $modelLabel = 'ruangan';
    protected static ?string $pluralModelLabel = 'ruangan';

    /** Tampil juga di halaman Lihat (bukan hanya Ubah). */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')
                    ->label('Nama Ruangan')
                    ->required()
                    ->maxLength(150)
                    ->datalist(['Poli Obgyn', 'Poli Kebidanan', 'Radiologi', 'Poli Jantung', 'Fetomaternal', 'IGD', 'Poli Anak'])
                    // tidak boleh dobel dalam customer yang sama
                    ->unique(
                        table: 'rooms',
                        column: 'name',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule->where('customer_id', $this->getOwnerRecord()->getKey()),
                    )
                    ->validationMessages(['unique' => 'Ruangan Dengan Nama Ini Sudah Ada Di Customer Ini.']),

                TextInput::make('location')
                    ->label('Lokasi / Lantai')
                    ->maxLength(150),

                TextInput::make('pic_name')->label('Nama PIC Ruangan')->maxLength(150),

                TextInput::make('pic_phone')->label('Telepon PIC')->tel()->maxLength(30),

                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('name')
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScopes([SoftDeletingScope::class]))
            ->columns([
                TextColumn::make('name')
                    ->label('Ruangan')
                    ->weight('medium')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Room $record) => $record->location),
                TextColumn::make('pic_name')
                    ->label('PIC')
                    ->placeholder('-')
                    ->description(fn (Room $record) => $record->pic_phone),
                TextColumn::make('notes')
                    ->label('Catatan')
                    ->limit(50)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('usgUnits.serial_number')
                    ->label('USG (SN)')
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),
                TextColumn::make('workstations.hostname')
                    ->label('PC')
                    ->badge()
                    ->color('gray')
                    ->placeholder('-'),
                TextColumn::make('installations.product_label')
                    ->label('Produk')
                    ->badge()
                    ->color('success')
                    ->placeholder('-'),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Ruangan')
                    ->icon('heroicon-o-plus')
                    ->modalWidth('2xl')
                    ->createAnother(true),
            ])
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Ubah')->modalWidth('2xl'),
                DeleteAction::make()->iconButton()->tooltip('Hapus'),
                RestoreAction::make()->iconButton()->tooltip('Pulihkan'),
                SafeForceDelete::make()
                    ->modalDescription('PERMANEN: ruangan ini beserta instalasi, alat USG & PC di dalamnya akan dihapus dan tidak bisa dikembalikan.')->iconButton()->tooltip('Hapus permanen'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum Ada Ruangan');
    }
}