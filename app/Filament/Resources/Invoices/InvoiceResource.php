<?php

namespace App\Filament\Resources\Invoices;

// File: app/Filament/Resources/Invoices/InvoiceResource.php  (FILE BARU)
// ATURAN: closure Filament memakai nama parameter bawaan ($query, $record, $state, $get, $set, $data).

use App\Enums\PaymentMethod;
use App\Enums\Product;
use App\Enums\TricefyPlan;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PurchaseOrder;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Storage;
use UnitEnum;
use App\Filament\Resources\Invoices\RelationManagers\InstallationsRelationManager;
use App\Filament\Resources\Invoices\RelationManagers\PaymentTermsRelationManager;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;
    protected static string|UnitEnum|null $navigationGroup = 'Penjualan';
    protected static ?string $navigationLabel = 'Invoice';

    /** Badge: invoice yang masih punya item belum diinstal (UI-01). */
    public static function getNavigationBadge(): ?string
    {
        $count = \App\Models\Invoice::query()
            ->whereHas('items', fn (\Illuminate\Database\Eloquent\Builder $query) => $query->whereDoesntHave('installation'))
            ->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Belum Diinstal';
    }
    protected static ?string $modelLabel = 'invoice';
    protected static ?string $pluralModelLabel = 'Invoice';
    protected static ?int $navigationSort = 3;
    protected static ?string $recordTitleAttribute = 'invoice_number';

    // ================= HELPER =================

    /** Bandingkan state Select (bisa string atau enum) dengan enum. */
    protected static function is(mixed $value, BackedEnum $case): bool
    {
        return ($value instanceof BackedEnum ? $value->value : $value) === $case->value;
    }

    /**
     * Isi awal item invoice dari produk di PO.
     * Contoh: PO "Tricefy ×2" -> 2 baris Tricefy.
     */
    /** Baris produk invoice dari SISA item PO yang belum ditagih (R-04). */
    public static function itemsFromPurchaseOrder(?PurchaseOrder $po, ?int $exceptInvoiceId = null): array
    {
        if (! $po) {
            return [];
        }

        $items = [];
        $i = 0;
        foreach ($po->items as $poItem) {
            for ($n = 0; $n < $poItem->remaining($exceptInvoiceId); $n++) {
                $items['item-' . $i++] = [
                    'purchase_order_item_id' => $poItem->id,
                    'product' => $poItem->product->value,
                    'notes' => $poItem->description,
                    'contract_years' => $poItem->product === Product::Tricefy ? 1 : null,
                    'tricefy_plan' => $poItem->product === Product::Tricefy ? TricefyPlan::Unlimited->value : null,
                ];
            }
        }

        return $items;
    }

    /** Sisa produk PO yang belum ditagih (semua item). */
    public static function remainingOnPurchaseOrder(?PurchaseOrder $po, ?int $exceptInvoiceId = null): int
    {
        return $po ? $po->items->sum(fn ($poItem) => $poItem->remaining($exceptInvoiceId)) : 0;
    }


    /** Kosongkan kolom yang tidak relevan dengan produk / paket sebelum disimpan. */
    public static function cleanItem(array $data): array
    {
        $isVp = static::is($data['product'] ?? null, Product::Viewpoint);

        if ($isVp) {
            $data['tricefy_plan'] = $data['study_quota'] = $data['scanner_quota'] = $data['contract_years'] = null;
        } else {
            $data['vp_package'] = $data['ge_order_number'] = null;
            if (! static::is($data['tricefy_plan'] ?? null, TricefyPlan::PerStudies)) {
                $data['study_quota'] = null;
            }
            if (! static::is($data['tricefy_plan'] ?? null, TricefyPlan::PerScanner)) {
                $data['scanner_quota'] = null;
            }
        }

        return $data;
    }

    // ================= FORM =================
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Purchase Order')
                ->icon(Heroicon::OutlinedDocumentText)
                ->columns(['default' => 1, 'md' => 3])
                ->columnSpanFull()
                ->schema([
                    Select::make('purchase_order_id')
                        ->label('Purchase Order')
                        ->options(fn (string $operation) => PurchaseOrder::query()
                            ->with(['customer', 'items'])
                            ->latest('po_date')
                            ->get()
                            ->when($operation === 'create', fn ($pos) => $pos->filter(fn (PurchaseOrder $po) => static::remainingOnPurchaseOrder($po) > 0))
                            ->mapWithKeys(fn (PurchaseOrder $po) => [$po->id => "{$po->po_number} — {$po->customer?->name}"])
                            ->all())
                        ->searchable()
                        ->required()
                        ->live()
                        ->disabledOn('edit')   // PO tidak bisa diganti setelah invoice dibuat
                        ->afterStateUpdated(function ($state, $set, string $operation) {
                            if ($operation === 'create') {
                                $set('items', static::itemsFromPurchaseOrder(PurchaseOrder::with('items')->find($state)));
                            }
                        })
                        ->columnSpanFull(),

                    // Info PO terpilih: tampil rapi sebagai data, bukan teks bantuan
                    TextEntry::make('po_customer')
                        ->label('Customer')
                        ->state(fn ($get) => PurchaseOrder::with('customer')->find($get('purchase_order_id'))?->customer?->name)
                        ->weight('semibold')
                        ->visible(fn ($get) => filled($get('purchase_order_id'))),
                    TextEntry::make('po_date_info')
                        ->label('Tanggal PO')
                        ->state(fn ($get) => PurchaseOrder::find($get('purchase_order_id'))?->po_date?->format('d/m/Y'))
                        ->visible(fn ($get) => filled($get('purchase_order_id'))),
                    TextEntry::make('po_items_info')
                        ->label('Produk Di PO')
                        ->state(fn ($get) => PurchaseOrder::with('items')->find($get('purchase_order_id'))?->items
                            ->map(fn ($poItem) => $poItem->product?->getLabel() . ' × ' . $poItem->quantity)->implode(', '))
                        ->visible(fn ($get) => filled($get('purchase_order_id'))),
                ]),

            Section::make('Data Invoice')
                ->icon(Heroicon::OutlinedReceiptPercent)
                ->columns(['default' => 1, 'md' => 3])
                ->columnSpanFull()
                ->schema([

                    TextInput::make('invoice_number')
                        ->label('No. Invoice')
                        ->required()
                        ->maxLength(100)
                        ->rule(fn (?\Illuminate\Database\Eloquent\Model $record) => \App\Filament\Support\UniqueCheck::rule(\App\Models\Invoice::class, 'invoice_number', 'No. Invoice', $record, upper: true)),

                    DatePicker::make('invoice_date')
                        ->label('Tanggal Rilis Invoice')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->default(now())
                        // tidak boleh sebelum tanggal PO
                        ->minDate(fn ($get) => PurchaseOrder::find($get('purchase_order_id'))?->po_date)
                        ->required(),

                    TextInput::make('final_price')
                        ->label('Harga Final (Grand Total)')
                        ->disabled(fn (?Invoice $record) => (bool) $record?->hasPayments())
                        ->prefix('Rp')
                        ->required()
                        ->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))
                        ->stripCharacters('.')
                        ->numeric()
                        ->minValue(1),

                    ToggleButtons::make('payment_method')
                        ->label('Pembayaran')
                        ->disabled(fn (?Invoice $record) => (bool) $record?->hasPayments())
                        ->options(PaymentMethod::class)
                        ->default(PaymentMethod::Cash->value)
                        ->inline()
                        ->live()
                        ->required(),

                    // Jadwal termin dibuat otomatis dari isian ini (tidak disimpan di tabel invoice)
                    TextInput::make('term_count')
                        ->label('Jumlah Termin')
                        ->numeric()
                        ->minValue(2)
                        ->maxValue(36)
                        ->default(2)
                        ->suffix('Kali')
                        ->dehydrated(false)
                        ->disabled(fn (?Invoice $record) => (bool) $record?->hasPayments())
                        ->visible(fn ($get) => in_array($get('payment_method'), [PaymentMethod::Cicil, PaymentMethod::Cicil->value], true))
                        ->required(fn ($get) => in_array($get('payment_method'), [PaymentMethod::Cicil, PaymentMethod::Cicil->value], true)),

                    DatePicker::make('first_due')
                        ->label(fn ($get) => in_array($get('payment_method'), [PaymentMethod::Cicil, PaymentMethod::Cicil->value], true) ? 'Jatuh Tempo Termin 1' : 'Jatuh Tempo')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->default(now()->addDays(30))
                        ->dehydrated(false)
                        ->disabled(fn (?Invoice $record) => (bool) $record?->hasPayments())
                        ->required(),

                    TextInput::make('interval_months')
                        ->label('Jarak Antar Termin')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(12)
                        ->default(1)
                        ->suffix('Bulan')
                        ->dehydrated(false)
                        ->disabled(fn (?Invoice $record) => (bool) $record?->hasPayments())
                        ->visible(fn ($get) => in_array($get('payment_method'), [PaymentMethod::Cicil, PaymentMethod::Cicil->value], true))
                        ->required(fn ($get) => in_array($get('payment_method'), [PaymentMethod::Cicil, PaymentMethod::Cicil->value], true)),

                    Textarea::make('notes')->label('Catatan')->rows(2)->autosize()
                        ->columnSpan(['default' => 1, 'md' => 2]),

                    FileUpload::make('file_path')
                        ->label('File Invoice (PDF / Gambar)')
                        ->disk('public')
                        ->directory('invoices')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                        ->maxSize(10240)
                        ->downloadable()
                        ->openable()
                        ->columnSpanFull(),
                ]),

            Section::make('Produk')
                ->icon(Heroicon::OutlinedCube)
                ->description('Diambil Dari PO')
                ->columnSpanFull()
                ->schema([
                        Repeater::make('items')
                        ->hiddenLabel()
                        ->disabled(fn (?Invoice $record) => (bool) $record?->hasInstallations())
                        ->hint(fn (?Invoice $record) => $record?->hasInstallations() ? '🔒 Terkunci: instalasi sudah dimulai' : null)
                        ->relationship()
                        ->orderColumn('sort')
                        ->minItems(1)
                        ->defaultItems(0)
                        ->addable(false)          // R-04: produk hanya dari PO
                        ->collapsible()
                        ->rule(fn (?Invoice $record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                            $counts = collect($value)->pluck('purchase_order_item_id')->filter()->countBy();

                            foreach ($counts as $poItemId => $count) {
                                $poItem = \App\Models\PurchaseOrderItem::find($poItemId);
                                $left = $poItem?->remaining($record?->getKey()) ?? 0;

                                if ($count > $left) {
                                    $fail("{$poItem?->product?->getLabel()} Melebihi Jumlah Di PO (Sisa {$left}).");
                                }
                            }
                        })
                        ->columns(6)
                        ->itemLabel(function (array $state): string {
                            $product = $state['product'] ?? null;
                            $product = $product instanceof Product ? $product : Product::tryFrom((string) $product);

                            return $product?->getLabel() ?? 'Produk';
                        })
                        ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => static::cleanItem($data))
                        ->mutateRelationshipDataBeforeSaveUsing(fn (array $data) => static::cleanItem($data))
                        ->schema([
                            Hidden::make('purchase_order_item_id'),

                            Select::make('product')
                                ->label('Produk')
                                ->options(Product::class)
                                ->native(false)
                                ->required()
                                ->live()
                                ->disabled()        // R-04: produk terkunci sesuai PO
                                ->dehydrated()
                                ->columnSpan(2),

                            // ---------- ViewPoint 6 ----------
                            TextInput::make('vp_package')
                                ->label('Package')
                                ->datalist(['Obgyn', 'Cardiac', 'Radiology', 'Fetal Echo', 'Gynecology'])
                                ->maxLength(100)
                                ->required(fn ($get) => static::is($get('product'), Product::Viewpoint))
                                ->visible(fn ($get) => static::is($get('product'), Product::Viewpoint))
                                ->columnSpan(2),
                            TextInput::make('ge_order_number')
                                ->label('No. Order GE')
                                ->maxLength(100)
                                ->visible(fn ($get) => static::is($get('product'), Product::Viewpoint))
                                ->columnSpan(2),

                            // ---------- Tricefy ----------
                            Select::make('tricefy_plan')
                                ->label('Paket')
                                ->options(TricefyPlan::class)
                                ->native(false)
                                ->live()
                                ->required(fn ($get) => static::is($get('product'), Product::Tricefy))
                                ->visible(fn ($get) => static::is($get('product'), Product::Tricefy))
                                ->columnSpan(2),
                            TextInput::make('study_quota')
                                ->label('Jumlah Studies')
                                ->numeric()
                                ->minValue(1)
                                ->suffix('Studies')
                                ->required(fn ($get) => static::is($get('product'), Product::Tricefy) && static::is($get('tricefy_plan'), TricefyPlan::PerStudies))
                                ->visible(fn ($get) => static::is($get('product'), Product::Tricefy) && static::is($get('tricefy_plan'), TricefyPlan::PerStudies))
                                ->columnSpan(1),
                            TextInput::make('scanner_quota')
                                ->label('Jumlah Scanner')
                                ->numeric()
                                ->minValue(1)
                                ->suffix('Scanner')
                                ->required(fn ($get) => static::is($get('product'), Product::Tricefy) && static::is($get('tricefy_plan'), TricefyPlan::PerScanner))
                                ->visible(fn ($get) => static::is($get('product'), Product::Tricefy) && static::is($get('tricefy_plan'), TricefyPlan::PerScanner))
                                ->columnSpan(1),
                            TextInput::make('contract_years')
                                ->label('Masa Kontrak')
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(10)
                                ->suffix('Tahun')
                                ->required(fn ($get) => static::is($get('product'), Product::Tricefy))
                                ->visible(fn ($get) => static::is($get('product'), Product::Tricefy))
                                ->columnSpan(1),

                            Textarea::make('notes')
                                ->label('Catatan')
                                ->rows(1)
                                ->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    // ================= DETAIL =================
    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            \Filament\Schemas\Components\View::make('filament.invoice-progress')
                ->columnSpanFull(),
            Section::make('Data Invoice')
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('purchaseOrder.po_number')
                        ->label('Purchase Order')
                        ->fontFamily('mono')
                        ->color('primary')
                        ->url(fn (Invoice $record) => PurchaseOrderResource::getUrl('view', ['record' => $record->purchase_order_id])),
                    TextEntry::make('purchaseOrder.customer.name')
                        ->label('Customer')
                        ->color('primary')
                        ->url(fn (Invoice $record) => $record->purchaseOrder?->customer_id
                            ? CustomerResource::getUrl('view', ['record' => $record->purchaseOrder->customer_id])
                            : null),
                    TextEntry::make('invoice_date')->label('Tanggal Invoice')->date('d/m/Y'),
                    TextEntry::make('payment_method')->label('Pembayaran')->badge(),
                    TextEntry::make('final_price')
                        ->label('Harga Final')
                        ->formatStateUsing(fn ($state) => Rupiah::format($state))
                        ->weight('bold')
                        ->size('lg'),
                    TextEntry::make('file_path')
                        ->label('File Invoice')
                        ->placeholder('Belum Diupload')
                        ->formatStateUsing(fn ($state) => $state ? 'Lihat File' : null)
                        ->url(fn (Invoice $record) => $record->file_path
                            ? Storage::disk('public')->url($record->file_path)
                            : null, shouldOpenInNewTab: true)
                        ->color('primary')
                        ->icon(Heroicon::OutlinedPaperClip),
                    TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpan(2),
                ]),

            Section::make('Produk')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('items')
                        ->hiddenLabel()
                        ->columns(4)
                        ->schema([
                            TextEntry::make('product')->label('Produk')->badge(),
                            TextEntry::make('summary')->label('Paket')->placeholder('-'),
                            TextEntry::make('ge_order_number')
                                ->label('No. Order GE')
                                ->placeholder('-')
                                ->fontFamily('mono')
                                ->visible(fn (InvoiceItem $record) => $record->product === Product::Viewpoint),
                            TextEntry::make('contract_years')
                                ->label('Masa Kontrak')
                                ->suffix(' Tahun')
                                ->visible(fn (InvoiceItem $record) => $record->product === Product::Tricefy),
                            TextEntry::make('notes')->label('Catatan')->placeholder('-'),
                        ]),
                ]),
        ]);
    }

    // ================= TABEL =================
    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('invoice_date', 'desc')
            ->striped()
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['purchaseOrder.customer', 'items']))
            ->recordUrl(fn (Invoice $record) => static::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('No. invoice')
                    ->fontFamily('mono')
                    ->weight('semibold')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Invoice $record) => $record->invoice_date?->format('d/m/Y')),

                TextColumn::make('purchaseOrder.customer.name')
                    ->label('Customer')
                    ->description(fn (Invoice $record) => 'PO ' . $record->purchaseOrder?->po_number)
                    ->wrap(),

                TextColumn::make('items.product')
                    ->label('Produk')
                    ->badge(),

                TextColumn::make('final_price')
                    ->label('Harga Final')
                    ->formatStateUsing(fn ($state) => Rupiah::format($state))
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('payment_method')->label('Bayar')->badge(),
                TextColumn::make('outstanding')
                    ->label('Sisa')
                    ->state(fn (Invoice $record) => $record->outstanding_amount)
                    ->formatStateUsing(fn ($state, Invoice $record) => $record->isCleared() ? 'Clear' : Rupiah::format($state))
                    ->badge()
                    ->color(fn (Invoice $record) => match (true) {
                        $record->isCleared() => 'success',
                        $record->paymentTerms()->overdue()->exists() => 'danger',
                        default => 'warning',
                    })
                    ->alignEnd(),
                TextColumn::make('progress')
                    ->label('Progres')
                    ->state(fn (Invoice $record) => $record->progressPercent())
                    ->formatStateUsing(fn ($state) => $state . '%')
                    ->badge()
                    ->color(fn ($state) => match (true) {
                        $state >= 100 => 'success',
                        $state >= 50 => 'info',
                        default => 'warning',
                    })
                    ->description(fn (Invoice $record) => 'Tahap: ' . ($record->currentStage()['label'] ?? 'Selesai')),
            ])
            ->filters([
                SelectFilter::make('customer')
                    ->label('Customer')
                    ->searchable()
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('purchaseOrder', fn (Builder $po) => $po->where('customer_id', $data['value']))
                        : $query),

                SelectFilter::make('product')
                    ->label('Produk')
                    ->options(Product::class)
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('items', fn (Builder $items) => $items->where('product', $data['value']))
                        : $query),

                SelectFilter::make('payment_method')->label('Pembayaran')->options(PaymentMethod::class),

                Filter::make('invoice_date')
                    ->label('Tanggal Invoice')
                    ->schema([
                        DatePicker::make('from')->label('Dari')->native(false)->displayFormat('d/m/Y'),
                        DatePicker::make('until')->label('Sampai')->native(false)->displayFormat('d/m/Y'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q2, $date) => $q2->whereDate('invoice_date', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q2, $date) => $q2->whereDate('invoice_date', '<=', $date))),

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
            ->emptyStateHeading('Belum Ada Invoice');
    }

        public static function getRelations(): array
    {
        return [
            InstallationsRelationManager::class,
            \App\Filament\Resources\Invoices\RelationManagers\BeritaAcaraRelationManager::class,
            \App\Filament\Resources\Invoices\RelationManagers\TukarFakturRelationManager::class,
            PaymentTermsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'create' => CreateInvoice::route('/create'),
            'view' => ViewInvoice::route('/{record}'),
            'edit' => EditInvoice::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['invoice_number', 'purchaseOrder.po_number', 'purchaseOrder.customer.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Customer' => $record->purchaseOrder?->customer?->name,
            'Harga' => Rupiah::format($record->final_price),
        ];
    }
}