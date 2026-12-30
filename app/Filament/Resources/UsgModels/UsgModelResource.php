<?php

namespace App\Filament\Resources\UsgModels;

// File: app/Filament/Resources/UsgModels/UsgModelResource.php  (FILE BARU)

use App\Filament\Resources\UsgModels\Pages\ManageUsgModels;
use App\Models\UsgModel;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use App\Filament\Support\SafeForceDelete;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class UsgModelResource extends Resource
{
    protected static ?string $model = UsgModel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?string $navigationLabel = 'Model USG';
    protected static ?string $modelLabel = 'model USG';
    protected static ?string $pluralModelLabel = 'Model USG';
    protected static ?int $navigationSort = 1;

    // Tidak tampil di sidebar — dibuka dari tombol "Kelola model USG" di halaman Alat USG.
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $recordTitleAttribute = 'model';

    // ---------------- FORM (muncul sebagai pop-up) ----------------
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('brand')
                    ->label('Merk')
                    ->required()
                    ->maxLength(100)
                    ->placeholder('contoh: GE')
                    // saran merk yang sudah pernah diinput
                    ->datalist(fn () => UsgModel::query()->distinct()->orderBy('brand')->pluck('brand')->all()),

                TextInput::make('model')
                    ->label('Model')
                    ->required()
                    ->maxLength(150)
                    ->placeholder('contoh: Voluson E10')
                    // tidak boleh dobel untuk merk yang sama (termasuk yang terhapus)
                    ->rule(fn (?\Illuminate\Database\Eloquent\Model $record, $get) => \App\Filament\Support\UniqueCheck::rule(
                        UsgModel::class, 'model', 'Model', $record,
                        fn ($query) => $query->where('brand', trim((string) $get('brand'))),
                    )),

                Toggle::make('is_active')
                    ->label('Aktif')
                    ->helperText('Matikan untuk menyembunyikan dari pilihan form instalasi.')
                    ->default(true)
                    ->columnSpanFull(),

                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    // ---------------- TABEL ----------------
    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('model')
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('units'))
            ->paginated([30, 60, 'all'])
            ->defaultPaginationPageOption('all')
            ->contentGrid(['md' => 2, 'xl' => 3])
            ->columns([
                \Filament\Tables\Columns\Layout\Split::make([
                    \Filament\Tables\Columns\Layout\Stack::make([
                        TextColumn::make('model')
                            ->weight('semibold')
                            ->searchable()
                            ->color(fn (UsgModel $record) => $record->is_active ? null : 'gray'),
                        TextColumn::make('usage')
                            ->state(fn (UsgModel $record) => $record->brand . ' · ' . match (true) {
                                ! $record->is_active => 'Nonaktif',
                                $record->units_count > 0 => "Dipakai {$record->units_count} Unit",
                                default => 'Belum Dipakai',
                            })
                            ->color(fn (UsgModel $record) => $record->is_active && $record->units_count > 0 ? 'info' : 'gray')
                            ->size('xs'),
                    ]),
                    ToggleColumn::make('is_active')->grow(false),
                ]),
            ])
            ->filters([
                SelectFilter::make('brand')
                    ->label('Merk')
                    ->options(fn () => UsgModel::query()->distinct()->orderBy('brand')->pluck('brand', 'brand')->all()),
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                \Filament\Actions\ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    SafeForceDelete::make('Model Ini Masih Dipakai Alat USG, Cukup Nonaktifkan.')->label('Hapus Permanen'),
                ]),
            ])
            ->emptyStateHeading('Belum Ada Model USG');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsgModels::route('/'),
        ];
    }

    /** Agar data terhapus tetap bisa difilter & dipulihkan. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /** Badge jumlah model aktif di menu samping. */
    public static function getNavigationBadge(): ?string
    {
        return (string) UsgModel::active()->count();
    }
}
