<?php

namespace App\Filament\Resources\Workstations;

// File: app/Filament/Resources/Workstations/WorkstationResource.php  (GANTI SELURUH ISI — versi R-01)
// Menu PC: spesifikasi langsung di setiap PC, kepemilikan (Stok SWIT / Diserahkan ke RS / Milik RS),
// data pembelian, penyerahan, drive C/D/E, pindah ruangan & riwayat.
// ATURAN: closure Filament memakai nama parameter bawaan ($query, $record, $state, $get, $set, $data).

use Illuminate\Validation\Rule;
use App\Enums\EquipmentStatus;
use App\Enums\PcOwnership;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Workstations\Pages\ManageWorkstations;
use App\Filament\Support\EquipmentFields;
use App\Filament\Support\SafeForceDelete;
use App\Models\Customer;
use App\Models\Installation;
use App\Models\Invoice;
use App\Models\Workstation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;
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

    protected static function is(mixed $value, PcOwnership $case): bool
    {
        return ($value instanceof PcOwnership ? $value->value : $value) === $case->value;
    }

    // ================= BAGIAN FORM (dipakai ulang) =================

    /** Isian spesifikasi (dipakai juga oleh "Tambah stok PC" & "+ PC milik RS" di instalasi). */
    public static function specFields(): array
    {
        return [
            \Filament\Forms\Components\ToggleButtons::make('device_type')
                ->label('Jenis Perangkat')
                ->options(\App\Enums\DeviceType::class)
                ->default(\App\Enums\DeviceType::Desktop->value)
                ->inline()
                ->columnSpanFull(),
            TextInput::make('processor')->label('Processor')->placeholder('Intel Core i5-10400F')->maxLength(150),
            TextInput::make('motherboard')->label('Motherboard')->placeholder('ASUS PRIME H510M-E')->maxLength(150),
            TextInput::make('gpu')->label('GPU / VGA')->placeholder('Nvidia GTX 1650 4 GB')->maxLength(150),
            TextInput::make('ram')->label('RAM')->placeholder('16 GB DDR4')->maxLength(100),
            TextInput::make('monitor')->label('Monitor')->placeholder('LG 24" Full HD')->maxLength(150),
            TextInput::make('os')->label('Sistem operasi')->placeholder('Windows 11 Pro 64-bit')->maxLength(100),
        ];
    }

    /** Daftar drive C/D/E (Repeater). $withRelationship = true untuk form yang menyimpan langsung ke model. */
    public static function drivesField(bool $withRelationship = true): Repeater
    {
        $repeater = Repeater::make('drives')
            ->label('Storage')
            ->columns(3)
            ->defaultItems(1)
            ->addActionLabel('Tambah drive')
            ->reorderable(false)
            ->columnSpanFull()
            ->schema([
                TextInput::make('letter')->label('Drive')->placeholder('C')->default('C')->required()->maxLength(5),
                TextInput::make('capacity')->label('Kapasitas')->placeholder('256 GB')->required()->maxLength(30),
                Select::make('type')->label('Jenis')->options(['SSD' => 'SSD', 'NVMe' => 'NVMe', 'HDD' => 'HDD'])->native(false),
            ]);

        return $withRelationship ? $repeater->relationship()->orderColumn('sort') : $repeater;
    }

    /** "1" → "PC-0001"; teks lain di-uppercase; kosong → null (otomatis). */
    public static function normalizePcNo($value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        return ctype_digit($value) ? sprintf('PC-%04d', (int) $value) : strtoupper($value);
    }

    /** Isian pembelian dari vendor. */
    public static function purchaseFields(): array
    {
        return [
            // Kolom DB tetap `purchase_invoice`, ditampilkan sebagai No. Purchase Request
            TextInput::make('purchase_invoice')->label('No. Purchase Request')->maxLength(100),
            DatePicker::make('purchase_date')->label('Tanggal beli')->native(false)->displayFormat('d/m/Y')->maxDate(now()),
        ];
    }

    // ================= FORM TAMBAH / UBAH 1 PC =================

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Kepemilikan & identitas')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    ToggleButtons::make('ownership')
                        ->label('Kepemilikan')
                        ->options(PcOwnership::class)
                        ->default(PcOwnership::MilikRs->value)
                        ->inline()
                        ->live()
                        ->required()
                        ->helperText('PC yang dibeli SWIT dari vendor sebaiknya ditambah lewat tombol "Tambah stok PC".')
                        ->columnSpanFull(),
                    TextInput::make('asset_code')
                        ->label('No. PC')
                        ->placeholder('Kosongkan = otomatis (PC-0001)')
                        ->maxLength(20)
                        ->rule(fn (?Workstation $record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                            $code = static::normalizePcNo($value);
                            if ($code && Workstation::withTrashed()->where('asset_code', $code)->whereKeyNot($record?->getKey())->exists()) {
                                $fail("No. PC {$code} sudah dipakai.");
                            }
                        })
                        ->dehydrateStateUsing(fn ($state) => static::normalizePcNo($state))
                        ->visible(fn ($get) => ! static::is($get('ownership'), PcOwnership::MilikRs)),
                    TextInput::make('hostname')->label('Hostname / nama PC')->placeholder('DESKTOP-RAD01')->maxLength(100),
                    TextInput::make('serial_number')
                        ->label('Serial number')
                        ->maxLength(100)
                        ->unique(ignoreRecord: true)
                        ->validationMessages(['unique' => 'SN PC ini sudah terdaftar.']),
                    TextInput::make('ip_address')->label('IP address')->placeholder('192.168.1.10')->ip()->maxLength(45),
                    TextInput::make('remote_id')->label('AnyDesk / TeamViewer ID')->maxLength(100),
                ]),

            Section::make('Spesifikasi')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    ...static::specFields(),
                    static::drivesField(),
                ]),

            Section::make('Pembelian')
                ->columns(2)
                ->columnSpanFull()
                ->collapsible()
                ->visible(fn ($get) => ! static::is($get('ownership'), PcOwnership::MilikRs))
                ->schema(static::purchaseFields()),

            Section::make('Penyerahan ke RS')
                ->columns(2)
                ->columnSpanFull()
                ->visible(fn ($get) => static::is($get('ownership'), PcOwnership::Diserahkan))
                ->schema([
                    DatePicker::make('handed_over_at')->label('Tanggal serah')->native(false)->displayFormat('d/m/Y'),
                    Select::make('handed_over_invoice_id')
                        ->label('Invoice')
                        ->options(fn () => Invoice::query()->with('purchaseOrder.customer')->latest('invoice_date')->get()
                            ->mapWithKeys(fn (Invoice $invoice) => [$invoice->id => "{$invoice->invoice_number} — {$invoice->purchaseOrder?->customer?->name}"])
                            ->all())
                        ->searchable(),
                ]),

            Section::make('Lokasi & status')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Group::make(EquipmentFields::roomPicker())
                        ->columns(2)
                        ->columnSpanFull()
                        ->hiddenOn('edit'), // ubah lokasi lewat "Pindah ruangan" agar riwayat tercatat
                    ToggleButtons::make('status')
                        ->label('Status')
                        ->options(EquipmentStatus::class)
                        ->default(EquipmentStatus::Aktif->value)
                        ->inline()
                        ->required()
                        ->columnSpanFull(),
                    Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    // ================= TAMBAH STOK PC (beberapa unit sekaligus) =================

    public static function addStockAction(): Action
    {
        return Action::make('addStock')
            ->label('Tambah stok PC')
            ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
            ->modalHeading('Tambah stok PC dari vendor')
            ->modalDescription('Isi spesifikasi & pembelian sekali, lalu SN tiap unit. Semua unit masuk sebagai "Stok SWIT" di gudang.')
            ->modalWidth('4xl')
            ->modalSubmitActionLabel('Simpan stok')
            ->schema([
                Section::make('Spesifikasi (sama untuk semua unit)')
                    ->columns(2)
                    ->schema([...static::specFields(), static::drivesField(withRelationship: false)]),
                Section::make('Pembelian')
                    ->columns(2)
                    ->schema(static::purchaseFields()),
                Section::make('Unit')
                    ->description('Spesifikasi di atas berlaku untuk semua unit. 1 baris = 1 PC: isi No. PC (mis. 1 → PC-0001); SN & hostname opsional. Contoh: beli 3 PC → klik "Tambah unit" sampai 3 baris.')
                    ->schema([
                        Repeater::make('units')
                            ->hiddenLabel()
                            ->columns(3)
                            ->defaultItems(1)
                            ->minItems(1)
                            ->maxItems(50)
                            ->addActionLabel('Tambah unit')
                            ->reorderable(false)
                            ->schema([
                                TextInput::make('no_pc')
                                    ->label('No. PC')
                                    ->prefix('PC-')
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(9999)
                                    ->required()
                                    ->distinct()
                                    ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                                        if (Workstation::withTrashed()->where('asset_code', sprintf('PC-%04d', (int) $value))->exists()) {
                                            $fail('No. PC ' . sprintf('PC-%04d', (int) $value) . ' sudah dipakai.');
                                        }
                                    })
                                    ->validationMessages(['distinct' => 'No. PC dobel di daftar ini.']),
                                TextInput::make('serial_number')
                                    ->label('Serial number (opsional)')
                                    ->maxLength(100)
                                    ->distinct()
                                    ->rule(Rule::unique('workstations', 'serial_number'))
                                    ->validationMessages(['unique' => 'SN sudah terdaftar.', 'distinct' => 'SN dobel di daftar ini.']),
                                TextInput::make('hostname')->label('Hostname (opsional)')->maxLength(100),
                            ]),
                    ]),
            ])
            ->action(function (array $data): void {
                $created = DB::transaction(function () use ($data) {
                    $base = collect($data)->only([
                        'device_type', 'processor', 'motherboard', 'gpu', 'ram', 'monitor', 'os',
                        'purchase_invoice', 'purchase_date',
                    ])->all();

                    $codes = [];
                    foreach ($data['units'] ?? [] as $unit) {
                        $pc = Workstation::create([
                            ...$base,
                            'ownership' => PcOwnership::StokSwit->value,
                            'status' => EquipmentStatus::Aktif->value,
                            'asset_code' => sprintf('PC-%04d', (int) $unit['no_pc']),
                            'serial_number' => filled($unit['serial_number'] ?? null) ? $unit['serial_number'] : null,
                            'hostname' => $unit['hostname'] ?? null,
                        ]);

                        foreach (array_values($data['drives'] ?? []) as $i => $drive) {
                            $pc->drives()->create([...$drive, 'sort' => $i]);
                        }

                        $codes[] = $pc->asset_code;
                    }

                    return $codes;
                });

                Notification::make()
                    ->title(count($created) . ' PC masuk stok gudang')
                    ->body(implode(', ', $created))
                    ->success()
                    ->send();
            });
    }

    // ================= TABEL =================

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['room.customer', 'drives']))
            ->columns([
                TextColumn::make('asset_code')
                    ->label('PC')
                    ->state(fn (Workstation $record) => $record->display_name)
                    ->fontFamily('mono')
                    ->weight('semibold')
                    ->searchable(['asset_code', 'hostname', 'serial_number'])
                    ->description(fn (Workstation $record) => $record->serial_number ? "SN {$record->serial_number}" : null),

                TextColumn::make('ownership')->label('Kepemilikan')->badge()
                    ->description(fn (Workstation $record) => collect([
                        $record->device_type?->getLabel(),
                        ($partner = $record->swapPartner()) ? '⇄ Ditukar ' . ($partner->asset_code ?: $partner->display_name) : null,
                    ])->filter()->implode(' · ') ?: null),

                TextColumn::make('apps')
                    ->label('Aplikasi Terpasang')
                    ->state(fn (Workstation $record) => Installation::query()
                        ->where('workstation_id', $record->getKey())
                        ->pluck('product')
                        ->map(fn ($product) => $product instanceof \App\Enums\Product ? $product->getLabel() : $product)
                        ->unique()->values()->all() ?: null)
                    ->badge()
                    ->color('success')
                    ->placeholder('-'),

                TextColumn::make('spec')
                    ->label('Spesifikasi')
                    ->state(fn (Workstation $record) => $record->spec_summary)
                    ->description(fn (Workstation $record) => collect([$record->motherboard, $record->monitor, $record->os])->filter()->implode(' · ') ?: null)
                    ->wrap(),

                TextColumn::make('room.customer.name')
                    ->label('Lokasi')
                    ->placeholder('Gudang')
                    ->description(fn (Workstation $record) => $record->room?->name)
                    ->wrap(),

                TextColumn::make('status')->label('Status')->badge()->sortable(),

                TextColumn::make('purchase_invoice')
                    ->label('No. PR')
                    ->searchable()
                    ->placeholder('-')
                    ->description(fn (Workstation $record) => $record->purchase_date?->format('d/m/Y'))
                    ->toggleable(),

                TextColumn::make('remote_id')->label('Remote ID')->copyable()->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('customer')
                    ->label('Customer')
                    ->searchable()
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('room', fn (Builder $room) => $room->where('customer_id', $data['value']))
                        : $query),
                SelectFilter::make('status')->label('Status')->options(EquipmentStatus::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EquipmentFields::moveAction()->iconButton()->tooltip('Pindah ruangan'),
                EquipmentFields::historyAction()->iconButton()->tooltip('Riwayat'),
                ActionGroup::make([
                    EditAction::make()->modalWidth('4xl'),
                    Action::make('duplicate')
                        ->label('Duplikat (PC sejenis)')
                        ->icon(Heroicon::OutlinedDocumentDuplicate)
                        ->modalHeading('Duplikat PC')
                        ->modalDescription('Membuat PC baru dengan spesifikasi & data pembelian yang sama. Isi SN unit baru.')
                        ->modalWidth('md')
                        ->schema([
                            TextInput::make('serial_number')->label('Serial number')->required()->maxLength(100)
                                ->rule(Rule::unique('workstations', 'serial_number')),
                            TextInput::make('hostname')->label('Hostname (opsional)')->maxLength(100),
                        ])
                        ->action(function (Workstation $record, array $data): void {
                            $copy = $record->replicate(['asset_code', 'serial_number', 'hostname', 'ip_address', 'remote_id', 'room_id', 'handed_over_at', 'handed_over_invoice_id']);
                            $copy->fill([
                                ...$data,
                                'ownership' => $record->ownership === PcOwnership::MilikRs ? PcOwnership::MilikRs->value : PcOwnership::StokSwit->value,
                                'status' => EquipmentStatus::Aktif->value,
                            ])->save();
                            foreach ($record->drives as $drive) {
                                $copy->drives()->create($drive->only(['letter', 'capacity', 'type', 'sort']));
                            }
                            Notification::make()->title('PC ' . $copy->display_name . ' dibuat.')->success()->send();
                        }),
                    Action::make('openInvoice')
                        ->label('Invoice penyerahan')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->visible(fn (Workstation $record) => (bool) $record->handed_over_invoice_id)
                        ->url(fn (Workstation $record) => $record->handed_over_invoice_id
                            ? InvoiceResource::getUrl('view', ['record' => $record->handed_over_invoice_id])
                            : null),
                    DeleteAction::make()
                        ->before(function (Workstation $record, DeleteAction $action) {
                            if (static::usedByInstallation($record)) {
                                \Filament\Notifications\Notification::make()
                                    ->title('PC Masih Dipakai Di Data Instalasi')
                                    ->body('Hapus Instalasinya Dulu (Atau Invoicenya), PC Akan Ikut Terhapus.')
                                    ->danger()->send();
                                $action->cancel();
                            }
                        }),
                    RestoreAction::make(),
                    SafeForceDelete::make(blockedWhen: fn (Workstation $record) => Installation::query()
                        ->where('workstation_id', $record->getKey())
                        ->orWhere('delivered_workstation_id', $record->getKey())
                        ->exists()
                            ? 'PC ini tercatat di data instalasi (sebagai PC tempat instal atau PC yang diserahkan).'
                            : null),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function (\Illuminate\Support\Collection $records) {
                            $blocked = $records->filter(fn (Workstation $pc) => static::usedByInstallation($pc));
                            $records->reject(fn (Workstation $pc) => static::usedByInstallation($pc))->each->delete();
                            if ($blocked->isNotEmpty()) {
                                \Filament\Notifications\Notification::make()
                                    ->title($blocked->count() . ' PC Tidak Dihapus Karena Masih Dipakai Di Data Instalasi')
                                    ->warning()->send();
                            }
                        }),
                ]),
            ])
            ->emptyStateHeading('Belum ada PC')
            ->emptyStateDescription('PC dari vendor: "Tambah stok PC". PC milik RS: ditambahkan dari form instalasi.');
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

    /** Badge menu = jumlah stok di gudang. */
    public static function getNavigationBadge(): ?string
    {
        $count = Workstation::query()->inStock()->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Stok PC Di Gudang';
    }

    /** PC masih tercatat di instalasi yang aktif (tempat instal atau PC yang diserahkan). */
    public static function usedByInstallation(Workstation $pc): bool
    {
        return Installation::query()
            ->where(fn ($query) => $query->where('workstation_id', $pc->getKey())->orWhere('delivered_workstation_id', $pc->getKey()))
            ->exists();
    }
}
