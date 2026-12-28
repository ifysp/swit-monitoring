<?php

namespace App\Filament\Resources\PurchaseOrders;

// File: app/Filament/Resources/PurchaseOrders/PurchaseOrderResource.php  (FILE BARU)
// ATURAN: closure Filament memakai nama parameter bawaan ($query, $record, $state, $get, $set, $data).

use App\Enums\Product;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\PurchaseOrders\Pages\CreatePurchaseOrder;
use App\Filament\Resources\PurchaseOrders\Pages\EditPurchaseOrder;
use App\Filament\Resources\PurchaseOrders\Pages\ListPurchaseOrders;
use App\Filament\Resources\PurchaseOrders\Pages\ViewPurchaseOrder;
use App\Models\Customer;
use App\Models\PurchaseOrder;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;
use App\Filament\Resources\PurchaseOrders\RelationManagers\InvoicesRelationManager;

class PurchaseOrderResource extends Resource
{
    protected static ?string $model = PurchaseOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;
    protected static string|UnitEnum|null $navigationGroup = 'Penjualan';
    protected static ?string $navigationLabel = 'Purchase Order';
    protected static ?string $modelLabel = 'purchase order';
    protected static ?string $pluralModelLabel = 'Purchase Order';
    protected static ?int $navigationSort = 2;
    protected static ?string $recordTitleAttribute = 'po_number';

    // ---------------- FORM ----------------
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data PO')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    Select::make('customer_id')
                        ->label('Customer')
                        ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                        // terisi otomatis bila dibuka dari halaman customer (?customer=ID)
                        ->default(fn () => request()->integer('customer') ?: null)
                        ->searchable()
                        ->live()
                        ->required()
                        ->columnSpan(1),

                    TextInput::make('po_number')
                        ->label('No. PO')
                        ->placeholder('PO010101')
                        ->required()
                        ->maxLength(100)
                        // unik per customer
                        ->unique(
                            table: 'purchase_orders',
                            column: 'po_number',
                            ignoreRecord: true,
                            modifyRuleUsing: fn (Unique $rule, $get) => $rule->where('customer_id', $get('customer_id')),
                        )
                        ->validationMessages(['unique' => 'No. PO ini sudah ada untuk customer tersebut.']),

                    DatePicker::make('po_date')
                        ->label('Tanggal PO')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->default(now())
                        ->maxDate(now())
                        ->required(),

                    FileUpload::make('file_path')
                        ->label('File PO (PDF/gambar)')
                        ->disk('public')
                        ->directory('purchase-orders')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                        ->maxSize(10240) // 10 MB
                        ->downloadable()
                        ->openable()
                        ->columnSpanFull(),

                    Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
                ]),

            Section::make('Produk Yang Dipesan')
                ->description('Detail Paket & No. Order GE Diisi Saat Membuat Invoice.')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->relationship()
                        ->orderColumn('sort')
                        ->columns(6)
                        ->defaultItems(1)
                        ->minItems(1)
                        ->addActionLabel('Tambah Produk')
                        ->reorderable()
                        ->schema([
                            Select::make('product')
                                ->label('Produk')
                                ->options(Product::class)
                                ->native(false)
                                ->required()
                                // R-04: produk yang sudah ditagih di invoice tidak bisa diganti
                                ->disabled(fn (?\App\Models\PurchaseOrderItem $record) => ($record?->billedCount() ?? 0) > 0)
                                ->dehydrated()
                                ->columnSpan(2),
                            TextInput::make('quantity')
                                ->label('Jumlah')
                                ->numeric()
                                // R-04: tidak boleh kurang dari yang sudah ditagih
                                ->minValue(fn (?\App\Models\PurchaseOrderItem $record) => max(1, $record?->billedCount() ?? 0))
                                ->helperText(fn (?\App\Models\PurchaseOrderItem $record) => ($record?->billedCount() ?? 0) > 0 ? $record->billing_label : null)
                                ->default(1)
                                ->required()
                                ->columnSpan(1),
                            TextInput::make('description')
                                ->label('Keterangan')
                                ->maxLength(255)
                                ->columnSpan(3),
                        ]),
                ]),
        ]);
    }

    // ---------------- DETAIL ----------------
    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data PO')
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('customer.name')
                        ->label('Customer')
                        ->url(fn (PurchaseOrder $record) => CustomerResource::getUrl('view', ['record' => $record->customer_id]))
                        ->color('primary'),
                    TextEntry::make('po_number')->label('No. PO')->copyable()->fontFamily('mono'),
                    TextEntry::make('po_date')->label('Tanggal PO')->date('d/m/Y'),
                    TextEntry::make('file_path')
                        ->label('File PO')
                        ->placeholder('Belum diupload')
                        ->formatStateUsing(fn ($state) => $state ? 'Lihat file' : null)
                        ->url(fn (PurchaseOrder $record) => $record->file_path
                            ? Storage::disk('public')->url($record->file_path)
                            : null, shouldOpenInNewTab: true)
                        ->color('primary')
                        ->icon(Heroicon::OutlinedPaperClip),
                    TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                ]),

            Section::make('Produk Yang Dipesan')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('items')
                        ->hiddenLabel()
                        ->columns(4)
                        ->schema([
                            TextEntry::make('product')->label('Produk')->badge(),
                            TextEntry::make('quantity')->label('Jumlah'),
                            TextEntry::make('billing_label')
                                ->label('Penagihan')
                                ->badge()
                                ->color(fn (\App\Models\PurchaseOrderItem $record) => $record->remaining() === 0 ? 'success' : 'warning'),
                            TextEntry::make('description')->label('Keterangan')->placeholder('-'),
                        ]),
                ]),
            // Daftar invoice dari PO ini ditambahkan di T-08
        ]);
    }

    // ---------------- TABEL ----------------
    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('po_date', 'desc')
            ->striped()
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['customer', 'items']))
            ->recordUrl(fn (PurchaseOrder $record) => static::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('po_number')
                    ->label('No. PO')
                    ->fontFamily('mono')
                    ->weight('semibold')
                    ->searchable()
                    ->sortable()
                    ->description(fn (PurchaseOrder $record) => $record->po_date?->format('d/m/Y')),

                TextColumn::make('customer.name')
                    ->label('Customer')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('items.product')
                    ->label('Produk')
                    ->badge(),

                TextColumn::make('file_path')
                    ->label('File')
                    ->formatStateUsing(fn ($state) => $state ? 'Ada' : null)
                    ->placeholder('Belum')
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'warning'),
                                TextColumn::make('invoices_count')
                    ->label('Invoice')
                    ->counts('invoices')
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'gray')
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('customer_id')
                    ->label('Customer')
                    ->searchable()
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all()),

                SelectFilter::make('product')
                    ->label('Produk')
                    ->options(Product::class)
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('items', fn (Builder $items) => $items->where('product', $data['value']))
                        : $query),

                Filter::make('po_date')
                    ->label('Tanggal PO')
                    ->schema([
                        DatePicker::make('from')->label('Dari')->native(false)->displayFormat('d/m/Y'),
                        DatePicker::make('until')->label('Sampai')->native(false)->displayFormat('d/m/Y'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q2, $date) => $q2->whereDate('po_date', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q2, $date) => $q2->whereDate('po_date', '<=', $date))),

                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make()->iconButton()->tooltip('Lihat'),
                EditAction::make()->iconButton()->tooltip('Ubah'),
                RestoreAction::make()->iconButton()->tooltip('Pulihkan'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada purchase order')
            ->emptyStateDescription('Klik "PO baru" untuk mencatat PO dari rumah sakit / klinik.');
    }

        public static function getRelations(): array
    {
        return [
            InvoicesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPurchaseOrders::route('/'),
            'create' => CreatePurchaseOrder::route('/create'),
            'view' => ViewPurchaseOrder::route('/{record}'),
            'edit' => EditPurchaseOrder::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['po_number', 'customer.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Customer' => $record->customer?->name,
            'Tanggal' => $record->po_date?->format('d/m/Y'),
        ];
    }
}
