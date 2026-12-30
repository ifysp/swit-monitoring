<?php

namespace App\Filament\Resources\UsgUnits;

// File: app/Filament/Resources/UsgUnits/UsgUnitResource.php  (FILE BARU)

use App\Enums\EquipmentStatus;
use App\Filament\Resources\UsgUnits\Pages\ManageUsgUnits;
use App\Filament\Support\EquipmentFields;
use App\Models\Customer;
use App\Models\UsgModel;
use App\Models\UsgUnit;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class UsgUnitResource extends Resource
{
    protected static ?string $model = UsgUnit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;
    protected static string|UnitEnum|null $navigationGroup = 'Perangkat';
    protected static ?string $navigationLabel = 'Alat USG';
    protected static ?string $modelLabel = 'alat USG';
    protected static ?string $pluralModelLabel = 'Alat USG';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'serial_number';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('usg_model_id')
                    ->label('Model USG')
                    // model aktif + model yang sedang dipakai record ini (walau sudah nonaktif)
                    ->options(fn (?UsgUnit $record) => UsgModel::query()
                        ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $record?->usg_model_id))
                        ->orderBy('brand')->orderBy('model')
                        ->get()
                        ->mapWithKeys(fn (UsgModel $m) => [$m->id => $m->full_name])
                        ->all())
                    ->searchable()
                    ->required(),

                TextInput::make('serial_number')
                    ->label('Serial number (SN)')
                    ->required()
                    ->maxLength(100)
                    ->rule(fn (?\Illuminate\Database\Eloquent\Model $record) => \App\Filament\Support\UniqueCheck::rule(\App\Models\UsgUnit::class, 'serial_number', 'SN', $record, upper: true)),

                Group::make(EquipmentFields::roomPicker())
                    ->columns(2)
                    ->columnSpanFull()
                    ->hiddenOn('edit'), // ubah lokasi lewat aksi "Pindah ruangan" agar riwayat tercatat

                ToggleButtons::make('status')
                    ->label('Status')
                    ->options(EquipmentStatus::class)
                    ->default(EquipmentStatus::Aktif->value)
                    ->inline()
                    ->required()
                    ->columnSpanFull(),

                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['usgModel', 'room.customer']))
            ->columns([
                TextColumn::make('serial_number')
                    ->label('SN')
                    ->fontFamily('mono')
                    ->weight('semibold')
                    ->copyable()
                    ->copyMessage('SN disalin')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('usgModel.model')
                    ->label('Model')
                    ->description(fn (UsgUnit $r) => $r->usgModel?->brand),

                TextColumn::make('room.customer.name')
                    ->label('Customer')
                    ->placeholder('Gudang / belum ditempatkan')
                    ->wrap(),

                TextColumn::make('room.name')
                    ->label('Ruangan')
                    ->placeholder('-'),

                TextColumn::make('status')->label('Status')->badge()->sortable(),

                TextColumn::make('updated_at')
                    ->label('Diubah')
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('customer')
                    ->label('Customer')
                    ->searchable()
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('room', fn ($r) => $r->where('customer_id', $data['value']))
                        : $query),
                SelectFilter::make('usg_model_id')
                    ->label('Model')
                    ->options(fn () => UsgModel::query()->orderBy('brand')->orderBy('model')->get()
                        ->mapWithKeys(fn ($m) => [$m->id => $m->full_name])->all()),
                SelectFilter::make('status')->label('Status')->options(EquipmentStatus::class),
                TernaryFilter::make('room_id')
                    ->label('Penempatan')
                    ->nullable()
                    ->trueLabel('Sudah di ruangan')
                    ->falseLabel('Di gudang'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EquipmentFields::moveAction()->iconButton()->tooltip('Pindah ruangan'),
                EquipmentFields::historyAction()->iconButton()->tooltip('Riwayat'),
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada alat USG')
            ->emptyStateDescription('USG tercatat saat instalasi: invoice → Isi instalasi → Alat USG → ikon +.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsgUnits::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}