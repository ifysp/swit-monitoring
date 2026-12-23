<?php

namespace App\Filament\Resources\Customers;

// File: app/Filament/Resources/Customers/CustomerResource.php  (GANTI SELURUH ISI — versi R-03)
use App\Filament\Resources\Customers\RelationManagers\PurchaseOrdersRelationManager;
use App\Enums\CustomerType;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\RoomsRelationManager;
use App\Filament\Resources\Customers\RelationManagers\InstallationsRelationManager;
use App\Filament\Resources\Customers\RelationManagers\ServiceVisitsRelationManager;
use App\Filament\Resources\Customers\RelationManagers\WorkstationsRelationManager;
use App\Models\Customer;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;
    protected static string|UnitEnum|null $navigationGroup = 'Penjualan';
    protected static ?string $navigationLabel = 'Customer / Site';
    protected static ?string $modelLabel = 'customer';
    protected static ?string $pluralModelLabel = 'Customer / Site';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'name';

    // ---------------- FORM (halaman Tambah / Ubah) ----------------
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data customer')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Nama')
                        ->placeholder('contoh: RSUD Pasar Rebo')
                        ->required()
                        ->maxLength(200)
                        ->unique(ignoreRecord: true)
                        ->validationMessages(['unique' => 'Customer dengan nama ini sudah ada.'])
                        ->columnSpanFull(),

                    Select::make('type')
                        ->label('Tipe')
                        ->options(CustomerType::class)
                        ->default(CustomerType::RumahSakit->value)
                        ->native(false)
                        ->required(),

                    TextInput::make('city')
                        ->label('Kota / Kabupaten')
                        ->maxLength(100)
                        ->datalist(fn () => Customer::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city')->all()),

                    TextInput::make('province')
                        ->label('Provinsi')
                        ->maxLength(100)
                        ->datalist(fn () => Customer::query()->whereNotNull('province')->distinct()->orderBy('province')->pluck('province')->all()),

                    Textarea::make('address')
                        ->label('Alamat')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),

            Section::make('PIC utama')
                ->description('Kontak di pihak rumah sakit / klinik.')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('pic_name')->label('Nama PIC')->maxLength(150),
                    TextInput::make('pic_phone')->label('Telepon / WA')->tel()->maxLength(30)
                        ->placeholder('08xxxxxxxxxx'),
                    TextInput::make('pic_email')->label('Email')->email()->maxLength(150),
                    Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    // ---------------- DETAIL (halaman Lihat) ----------------
    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data customer')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('type')->label('Tipe')->badge(),
                    TextEntry::make('city')->label('Kota')->placeholder('-'),
                    TextEntry::make('province')->label('Provinsi')->placeholder('-'),
                    TextEntry::make('address')->label('Alamat')->placeholder('-')->columnSpanFull(),
                ]),
            Section::make('PIC utama')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('pic_name')->label('Nama')->placeholder('-'),
                    TextEntry::make('pic_phone')->label('Telepon')->placeholder('-')
                        ->copyable()->copyMessage('Nomor disalin'),
                    TextEntry::make('pic_email')->label('Email')->placeholder('-')
                        ->copyable()->copyMessage('Email disalin'),
                    TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                ]),
        ]);
    }

    // ---------------- TABEL ----------------
    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->striped()
            ->recordUrl(fn (Customer $r) => static::getUrl('view', ['record' => $r]))
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->weight('semibold')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Customer $r) => $r->address ? str($r->address)->limit(60) : null),

                TextColumn::make('type')->label('Tipe')->badge()->sortable(),

                TextColumn::make('city')->label('Kota')->placeholder('-')->searchable()->sortable(),

                TextColumn::make('pic_name')
                    ->label('PIC')
                    ->placeholder('-')
                    ->searchable()
                    ->description(fn (Customer $r) => $r->pic_phone),

                TextColumn::make('rooms_count')
                    ->label('Ruangan')
                    ->counts('rooms')
                    ->badge()
                    ->color('gray')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')->label('Tipe')->options(CustomerType::class),
                SelectFilter::make('city')
                    ->label('Kota')
                    ->searchable()
                    ->options(fn () => Customer::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city', 'city')->all()),
                TrashedFilter::make()->label('Data terhapus'),
            ])
            ->recordActions([
                ViewAction::make()->iconButton()->tooltip('Lihat'),
                EditAction::make()->iconButton()->tooltip('Ubah'),
                RestoreAction::make()->iconButton()->tooltip('Pulihkan'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada customer')
            ->emptyStateDescription('Klik "Customer baru" untuk menambahkan rumah sakit / klinik.');
    }

    public static function getRelations(): array
    {
        return [
            RoomsRelationManager::class,
            PurchaseOrdersRelationManager::class,
            InstallationsRelationManager::class,
            WorkstationsRelationManager::class,
            ServiceVisitsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'create' => CreateCustomer::route('/create'),
            'view' => ViewCustomer::route('/{record}'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    // ---------------- Pencarian global (kotak Search di atas) ----------------
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'city', 'pic_name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return array_filter([
            'Tipe' => $record->type?->getLabel(),
            'Kota' => $record->city,
        ]);
    }
}