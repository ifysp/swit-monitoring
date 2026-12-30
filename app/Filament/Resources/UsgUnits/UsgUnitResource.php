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
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['usgModel', 'room.customer', 'installations.workstation']))
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('usgModel.full_name')->weight('semibold'),
                        TextColumn::make('serial_number')
                            ->fontFamily('mono')
                            ->badge()
                            ->color('gray')
                            ->copyable()
                            ->copyMessage('SN Disalin')
                            ->searchable(),
                    ])->space(1)->grow(false)->extraAttributes(['style' => 'min-width: 14rem']),

                    Stack::make([
                        TextColumn::make('room.customer.name')
                            ->weight('semibold')
                            ->placeholder('Belum Ditempatkan')
                            ->searchable(),
                        TextColumn::make('room.name')
                            ->icon(Heroicon::OutlinedMapPin)
                            ->color('gray')
                            ->size('sm')
                            ->placeholder('Gudang'),
                    ])->grow(false)->extraAttributes(['style' => 'min-width: 15rem']),

                    Stack::make([
                        TextColumn::make('apps')
                            ->state(fn (UsgUnit $record) => $record->installations->map(fn ($i) => $i->product?->getLabel())->filter()->unique()->values()->all() ?: null)
                            ->badge()
                            ->color('info')
                            ->placeholder('Belum Terpasang Aplikasi'),
                        TextColumn::make('pc')
                            ->state(function (UsgUnit $record) {
                                $pc = $record->installations->first(fn ($i) => $i->workstation)?->workstation;

                                return $pc ? $pc->display_name . ' · ' . $pc->ownership?->getLabel() : null;
                            })
                            ->icon(Heroicon::OutlinedComputerDesktop)
                            ->color('gray')
                            ->size('sm'),
                    ])->space(1),

                    Stack::make([
                        TextColumn::make('status')->badge(),
                        TextColumn::make('since')
                            ->state(function (UsgUnit $record) {
                                $installed = $record->installations->min('installed_at');

                                return $installed
                                    ? 'Dipasang ' . \Illuminate\Support\Carbon::parse($installed)->locale('id')->translatedFormat('d M Y')
                                    : 'Didata ' . $record->created_at?->locale('id')->translatedFormat('d M Y');
                            })
                            ->color('gray')
                            ->size('xs'),
                    ])->space(1)->grow(false)->alignment(\Filament\Support\Enums\Alignment::End)->extraAttributes(['style' => 'min-width: 9rem']),
                ])->from('md'),
            ])
            ->recordClasses(fn (UsgUnit $record) => $record->room_id ? null : 'swit-row-pending')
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
                    ->trueLabel('Sudah Di Ruangan')
                    ->falseLabel('Di Gudang'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EquipmentFields::moveAction()->iconButton()->tooltip('Pindah Ruangan'),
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
            ->emptyStateHeading('Belum Ada Alat USG');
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