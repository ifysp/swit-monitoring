<?php

namespace App\Filament\Resources\Workstations;

// File: app/Filament/Resources/Workstations/WorkstationResource.php  (FILE BARU)

use App\Enums\EquipmentStatus;
use App\Enums\PcSource;
use App\Filament\Resources\Workstations\Pages\ManageWorkstations;
use App\Filament\Support\EquipmentFields;
use App\Models\Customer;
use App\Models\PcSpec;
use App\Models\Workstation;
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

class WorkstationResource extends Resource
{
    protected static ?string $model = Workstation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;
    protected static string|UnitEnum|null $navigationGroup = 'Perangkat';
    protected static ?string $navigationLabel = 'PC';
    protected static ?string $modelLabel = 'PC';
    protected static ?string $pluralModelLabel = 'PC';
    protected static ?int $navigationSort = 2;
    protected static ?string $recordTitleAttribute = 'hostname';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('pc_spec_id')
                    ->label('Spesifikasi PC')
                    ->options(fn (?Workstation $record) => PcSpec::query()
                        ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $record?->pc_spec_id))
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(fn (PcSpec $s) => [$s->id => "{$s->name} ({$s->source->getLabel()})"])
                        ->all())
                    ->searchable()
                    ->live()
                    ->required()
                    ->helperText(fn ($get) => ($spec = PcSpec::find($get('pc_spec_id')))
                        ? ($spec->summary ?: 'Spesifikasi belum diisi')
                        : 'Template dari Master Data → Spesifikasi PC')
                    ->columnSpanFull(),

                TextInput::make('hostname')
                    ->label('Hostname / nama PC')
                    ->placeholder('USER01')
                    ->required()
                    ->maxLength(100),

                TextInput::make('serial_number')
                    ->label('Serial number')
                    ->maxLength(100)
                    ->unique(ignoreRecord: true)
                    ->validationMessages(['unique' => 'SN PC ini sudah terdaftar.']),

                TextInput::make('ip_address')
                    ->label('IP address')
                    ->placeholder('192.168.1.10')
                    ->ip()
                    ->maxLength(45),

                TextInput::make('remote_id')
                    ->label('AnyDesk / TeamViewer ID')
                    ->maxLength(100),

                Group::make(EquipmentFields::roomPicker())
                    ->columns(2)
                    ->columnSpanFull()
                    ->hiddenOn('edit'),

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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['pcSpec', 'room.customer']))
            ->columns([
                TextColumn::make('hostname')
                    ->label('Hostname')
                    ->fontFamily('mono')
                    ->weight('semibold')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Workstation $r) => $r->serial_number ? "SN {$r->serial_number}" : null),

                TextColumn::make('pcSpec.source')
                    ->label('Asal')
                    ->badge(),

                TextColumn::make('pcSpec.name')
                    ->label('Spesifikasi')
                    ->description(fn (Workstation $r) => $r->pcSpec?->role?->getLabel())
                    ->wrap(),

                TextColumn::make('room.customer.name')
                    ->label('Customer')
                    ->placeholder('Gudang / belum ditempatkan')
                    ->wrap(),

                TextColumn::make('room.name')->label('Ruangan')->placeholder('-'),

                TextColumn::make('remote_id')
                    ->label('Remote ID')
                    ->copyable()
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('ip_address')
                    ->label('IP')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('status')->label('Status')->badge()->sortable(),
            ])
            ->filters([
                SelectFilter::make('customer')
                    ->label('Customer')
                    ->searchable()
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('room', fn ($r) => $r->where('customer_id', $data['value']))
                        : $query),
                SelectFilter::make('source')
                    ->label('Asal PC')
                    ->options(PcSource::class)
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('pcSpec', fn ($s) => $s->where('source', $data['value']))
                        : $query),
                SelectFilter::make('status')->label('Status')->options(EquipmentStatus::class),
                TernaryFilter::make('room_id')
                    ->label('Penempatan')
                    ->nullable()
                    ->trueLabel('Sudah di ruangan')
                    ->falseLabel('Di gudang'),
                TrashedFilter::make()->label('Data terhapus'),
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
            ->emptyStateHeading('Belum ada PC')
            ->emptyStateDescription('Klik "Tambah PC", pilih spesifikasi lalu isi hostname.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageWorkstations::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}