<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

// File: app/Filament/Resources/Invoices/RelationManagers/InstallationsRelationManager.php  (GANTI SELURUH ISI — versi R-03)
// Tabel "Instalasi" di halaman detail invoice: 1 baris = 1 produk (item invoice).
// ATURAN: closure Filament memakai nama parameter bawaan ($query, $record, $state, $get, $set, $data).

use Illuminate\Validation\Rule;
use App\Enums\LicenseType;
use App\Enums\PcOwnership;
use App\Filament\Resources\Workstations\WorkstationResource;
use App\Enums\Product;
use App\Filament\Support\ActivationActions;
use App\Filament\Support\LicenseActions;
use App\Models\Installation;
use App\Models\InvoiceItem;
use App\Models\Room;
use App\Models\UsgModel;
use App\Models\UsgUnit;
use App\Models\Workstation;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class InstallationsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Instalasi';

    /** Badge di tab: jumlah produk terinstal, contoh "1/2". */
    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return $ownerRecord->installations()->count() . '/' . $ownerRecord->items()->count();
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return $ownerRecord->isFullyInstalled() && $ownerRecord->isFullyActivated() ? 'success' : 'warning';
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    // ================= HELPER =================

    protected function customerId(): ?int
    {
        return $this->getOwnerRecord()->purchaseOrder?->customer_id;
    }

    /** Pilihan USG: yang ada di ruangan terpilih + yang masih di gudang + yang sedang dipilih. */
    public static function usgOptions(?int $roomId, ?int $selectedId): array
    {
        return UsgUnit::query()
            ->with('usgModel')
            ->where(fn (Builder $w) => $w
                ->when($roomId, fn (Builder $w2) => $w2->where('room_id', $roomId))
                ->orWhereNull('room_id')
                ->when($selectedId, fn (Builder $w2) => $w2->orWhere('id', $selectedId)))
            ->orderBy('serial_number')
            ->get()
            ->mapWithKeys(fn (UsgUnit $u) => [
                $u->id => $u->label . ($u->room_id ? '' : '  (di gudang)'),
            ])
            ->all();
    }

    /** Pilihan PC SWIT: stok di gudang + PC SWIT yang sudah diserahkan ke ruangan ini + yang sedang dipilih. */
    protected static function switPcOptions(?int $roomId, ?int $selectedId): array
    {
        return Workstation::query()
            ->with('drives')
            ->where(fn (Builder $w) => $w
                // Hanya PC stok gudang. PC yang sudah diserahkan ke customer tidak bisa dipakai lagi
                // (kecuali PC yang memang sudah tersimpan di instalasi ini, saat edit).
                ->where(fn (Builder $w2) => $w2->inStock())
                ->when($selectedId, fn (Builder $w2) => $w2->orWhere('id', $selectedId)))
            ->orderBy('asset_code')
            ->get()
            ->mapWithKeys(fn (Workstation $pc) => [
                $pc->id => $pc->label,
            ])
            ->all();
    }

    /** Pilihan PC milik RS di ruangan ini + yang sedang dipilih. */
    /** Semua PC yang sudah ada di ruangan (diserahkan / milik RS) — 1 PC bisa dipakai Tricefy & ViewPoint sekaligus. */
    public static function roomPcOptions(?int $roomId, ?int $selectedId = null): array
    {
        if (! $roomId && ! $selectedId) {
            return [];
        }

        $pcs = Workstation::query()
            ->with('drives')
            ->where(fn (Builder $w) => $w
                ->where(fn (Builder $w2) => $w2->where('room_id', $roomId ?? 0)->whereNot('ownership', PcOwnership::StokSwit->value))
                ->when($selectedId, fn (Builder $w2) => $w2->orWhere('id', $selectedId)))
            ->orderBy('asset_code')->orderBy('hostname')
            ->get();

        // PC SWIT hasil tukar digabung dengan PC RS-nya jadi 1 pilihan: "PC-0001 ⇄ RSUD-0001"
        $options = [];
        $hidden = [];
        foreach ($pcs as $pc) {
            $partner = $pc->swapPartner();
            if ($partner && $pc->ownership === PcOwnership::MilikRs) {
                $hidden[] = $partner->getKey();
                $options[$pc->id] = ($partner->asset_code ?: $partner->display_name) . ' ⇄ ' . $pc->label . '  [Ditukar]';
            }
        }
        foreach ($pcs as $pc) {
            if (! isset($options[$pc->id]) && ! in_array($pc->id, $hidden, true)) {
                $options[$pc->id] = $pc->label . '  [' . $pc->ownership->getLabel() . ']';
            }
        }

        return $options;
    }

    protected static function rsPcOptions(?int $roomId, ?int $selectedId): array
    {
        return Workstation::query()
            ->with('drives')
            ->where(fn (Builder $w) => $w
                ->where(fn (Builder $w2) => $w2
                    ->where('room_id', $roomId ?? 0)
                    ->where('ownership', PcOwnership::MilikRs->value))
                ->when($selectedId, fn (Builder $w2) => $w2->orWhere('id', $selectedId)))
            ->orderBy('hostname')
            ->get()
            ->mapWithKeys(fn (Workstation $pc) => [$pc->id => $pc->label])
            ->all();
    }

    /** Form tambah USG (model + SN) — dipakai di instalasi & catat instalasi lama. */
    public static function newUsgForm(): array
    {
        return [
            Select::make('usg_model_id')
                ->label('Model USG')
                ->options(fn () => UsgModel::query()->where('is_active', true)->orderBy('brand')->orderBy('model')
                    ->get()->mapWithKeys(fn (UsgModel $m) => [$m->id => trim("{$m->brand} {$m->model}")])->all())
                ->searchable()
                ->required(),
            TextInput::make('serial_number')
                ->label('Serial Number (SN)')
                ->required()
                ->maxLength(100)
                ->rule(\App\Filament\Support\UniqueCheck::rule(UsgUnit::class, 'serial_number', 'SN', upper: true)),
        ];
    }

    /** USG baru langsung tercatat milik RS di ruangan instalasi. */
    public static function createUsg(array $data, $roomId): int
    {
        return UsgUnit::create([
            'usg_model_id' => $data['usg_model_id'],
            'serial_number' => strtoupper(trim($data['serial_number'])),
            'room_id' => $roomId,
            'status' => 'aktif',
        ])->getKey();
    }

    /** Form singkat "+ PC milik RS" (dipakai di createOptionForm). */
    public static function newRsPcForm(): array
    {
        return [
            TextInput::make('hostname')->label('Hostname / Nama PC')->required()->maxLength(100),
            TextInput::make('serial_number')->label('Serial Number')->maxLength(100)
                ->rule(\App\Filament\Support\UniqueCheck::rule(Workstation::class, 'serial_number', 'SN', upper: true)),
            ...WorkstationResource::specFields(),
            WorkstationResource::drivesField(withRelationship: false),
            TextInput::make('ip_address')->label('IP Address')->ip()->maxLength(45),
            TextInput::make('remote_id')->label('AnyDesk / TeamViewer ID')->maxLength(100),
        ];
    }

    public static function createRsPc(array $data, $roomId, string $ownership = 'milik_rs'): int
    {
        // Hostname sama di ruangan yang sama = PC yang sama → pakai yang sudah ada, jangan dobel
        $hostname = strtoupper(trim((string) ($data['hostname'] ?? '')));
        if ($roomId && $hostname !== '') {
            $existing = Workstation::query()->where('room_id', $roomId)->where('hostname', $hostname)->value('id');
            if ($existing) {
                return $existing;
            }
        }

        $pc = Workstation::create([
            ...collect($data)->except('drives')->all(),
            'ownership' => $ownership,
            'status' => 'aktif',
            'room_id' => $roomId,
        ]);

        foreach (array_values($data['drives'] ?? []) as $i => $drive) {
            $pc->drives()->create([...$drive, 'sort' => $i]);
        }

        return $pc->getKey();
    }

    /** PC stok SWIT yang dipakai di instalasi → pindah ke ruangan & menjadi "Diserahkan ke RS". */
    protected static function handOver(?Workstation $pc, int $roomId, string $date, $invoice): void
    {
        if (! $pc) {
            return;
        }

        static::placeEquipment($pc, $roomId, $date, $invoice->invoice_number);

        if ($pc->ownership !== PcOwnership::MilikRs) {
            $pc->forceFill([
                'ownership' => PcOwnership::Diserahkan->value,
                'handed_over_at' => $pc->handed_over_at ?? $date,
                'handed_over_invoice_id' => $pc->handed_over_invoice_id ?? $invoice->getKey(),
            ])->save();
        }
    }

    /** Alat yang masih di gudang otomatis dipindah ke ruangan instalasi (tercatat di riwayat). */
    protected static function placeEquipment(UsgUnit|Workstation|null $equipment, int $roomId, string $date, string $invoiceNumber): void
    {
        if ($equipment && (int) $equipment->room_id !== $roomId) {
            $equipment->moveTo($roomId, $date, "Instalasi invoice {$invoiceNumber}");
        }
    }

    // ================= FORM INSTALASI =================

    protected function installationForm(InvoiceItem $item): array
    {
        $isVp = $item->product === Product::Viewpoint;
        $cols = ['default' => 1, 'md' => 2];   // 1 kolom di HP, 2 kolom di laptop

        return [
            Section::make('Lokasi')
                ->icon(Heroicon::OutlinedMapPin)
                ->columns($cols)
                ->columnSpanFull()
                ->schema([
                    DatePicker::make('installed_at')
                        ->label('Tanggal Instalasi')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->default(now())
                        ->required(),

                    Select::make('room_id')
                        ->label('Ruangan')
                        ->options(fn () => Room::query()
                            ->where('customer_id', $this->customerId())
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function ($state, $set) {
                            $set('usg_unit_id', null);
                            $set('rs_pc_id', null);
                            $set('room_pc_id', null);
                            $set('pc_source', filled(static::roomPcOptions((int) $state)) ? 'ada' : 'stok');
                        })
                        // tambah ruangan baru langsung dari sini
                        ->createOptionForm([
                            TextInput::make('name')->label('Nama Ruangan')->required()->maxLength(150)
                                ->rule(fn () => \App\Filament\Support\UniqueCheck::rule(Room::class, 'name', 'Ruangan', scope: fn ($query) => $query->where('customer_id', $this->customerId()))),
                            TextInput::make('location')->label('Lokasi / Lantai')->maxLength(150),
                        ])
                        ->createOptionModalHeading('Tambah Ruangan')
                        ->createOptionUsing(fn (array $data) => Room::create([
                            'customer_id' => $this->customerId(),
                            'name' => $data['name'],
                            'location' => $data['location'] ?? null,
                        ])->getKey()),

                    Select::make('usg_unit_id')
                        ->label('Alat USG (SN)')
                        ->options(fn ($get) => static::usgOptions($get('room_id'), $get('usg_unit_id')))
                        ->searchable()
                        ->required()
                        ->disabled(fn ($get) => blank($get('room_id')))
                        ->createOptionForm(static::newUsgForm())
                        ->createOptionModalHeading('Tambah Alat USG')
                        ->createOptionUsing(fn (array $data, $get) => static::createUsg($data, $get('room_id')))
                        ->columnSpanFull(),
                ]),

            Section::make('PC')
                ->icon(Heroicon::OutlinedComputerDesktop)
                ->columns($cols)
                ->columnSpanFull()
                ->schema([
                    ToggleButtons::make('pc_source')
                        ->label('PC Yang Dipakai')
                        ->options([
                            'ada' => 'Pakai PC Yang Sudah Terpasang',
                            'stok' => 'PC Dari SWIT',
                            'rs' => 'PC Milik RS',
                            'tukar' => 'PC Milik RS + PC SWIT Diserahkan',
                        ])
                        ->default('stok')
                        ->columns(['default' => 1, 'md' => 2])
                        ->live()
                        ->required()
                        ->columnSpanFull(),

                    Select::make('room_pc_id')
                        ->label('PC Di Ruangan Ini')
                        ->options(fn ($get) => static::roomPcOptions($get('room_id'), $get('room_pc_id')))
                        ->searchable()
                        ->visible(fn ($get) => $get('pc_source') === 'ada')
                        ->required(fn ($get) => $get('pc_source') === 'ada')
                        ->columnSpanFull(),

                    Select::make('stock_pc_id')
                        ->label(fn ($get) => $get('pc_source') === 'tukar' ? 'PC SWIT Yang Diserahkan' : 'PC SWIT')
                        ->options(fn ($get) => static::switPcOptions($get('room_id'), $get('stock_pc_id')))
                        ->searchable()
                        ->visible(fn ($get) => in_array($get('pc_source'), ['stok', 'tukar']))
                        ->required(fn ($get) => in_array($get('pc_source'), ['stok', 'tukar']))
                        ->columnSpan(fn ($get) => $get('pc_source') === 'tukar' ? 1 : 'full'),

                    Select::make('rs_pc_id')
                        ->label('PC Milik RS')
                        ->options(fn ($get) => static::rsPcOptions($get('room_id'), $get('rs_pc_id')))
                        ->searchable()
                        ->visible(fn ($get) => in_array($get('pc_source'), ['rs', 'tukar']))
                        ->required(fn ($get) => in_array($get('pc_source'), ['rs', 'tukar']))
                        ->columnSpan(fn ($get) => $get('pc_source') === 'tukar' ? 1 : 'full')
                        ->disabled(fn ($get) => blank($get('room_id')))
                        ->createOptionForm(static::newRsPcForm())
                        ->createOptionModalHeading('Tambah PC Milik RS')
                        ->createOptionUsing(fn (array $data, $get) => static::createRsPc($data, $get('room_id'))),

                    Select::make('swap_reason')
                        ->label('Alasan RS Pakai PC Sendiri')
                        ->options(\App\Enums\SwapReason::class)
                        ->visible(fn ($get) => $get('pc_source') === 'tukar'),

                    TextInput::make('swap_reason_note')
                        ->label('Keterangan')
                        ->maxLength(255)
                        ->visible(fn ($get) => $get('pc_source') === 'tukar'),
                ]),

            Section::make('Data ViewPoint 6')
                ->icon(Heroicon::OutlinedKey)
                ->columns($cols)
                ->columnSpanFull()
                ->visible($isVp)
                ->schema([
                    TextInput::make('app_version')
                        ->label('Versi Aplikasi')
                        ->datalist(['14.5', '14.4', '14.3', '6.14'])
                        ->required($isVp)
                        ->maxLength(30),
                    TextInput::make('site_id')
                        ->label('Site ID')
                        ->required($isVp)
                        ->maxLength(100),

                    \Filament\Schemas\Components\Fieldset::make('Lisensi ViewPoint')
                        ->statePath('license')
                        ->columns($cols)
                        ->columnSpanFull()
                        ->visible($isVp && ! $item->installation?->activeLicense)
                        ->schema([
                            ToggleButtons::make('type')
                                ->label('Jenis Lisensi')
                                ->options(LicenseType::class)
                                ->default(LicenseType::Final->value)
                                ->inline()
                                ->live()
                                ->columnSpanFull(),
                            TextInput::make('source_site_id')
                                ->label('Site ID Asal Lisensi')
                                ->maxLength(100)
                                ->visible(fn ($get) => in_array($get('type'), [LicenseType::Temporary, LicenseType::Temporary->value], true))
                                ->required(fn ($get) => in_array($get('type'), [LicenseType::Temporary, LicenseType::Temporary->value], true) && filled($get('file_path'))),
                            \Filament\Forms\Components\FileUpload::make('file_path')
                                ->label('File Lisensi (.lic / .zip / .txt)')
                                ->disk('public')
                                ->directory('vp-licenses')
                                ->storeFileNamesIn('original_name')
                                ->rules(['extensions:lic,zip,txt'])
                                ->maxSize(5120)
                                ->live()
                                ->columnSpanFull(),
                            DatePicker::make('issued_at')
                                ->label('Tanggal Dipasang')
                                ->native(false)
                                ->displayFormat('d/m/Y')
                                ->default(now()),
                            DatePicker::make('valid_until')
                                ->label('Berlaku Sampai')
                                ->native(false)
                                ->displayFormat('d/m/Y')
                                ->default('2099-12-31'),
                        ]),
                ]),

            Section::make('Akun Tricefy')
                ->icon(Heroicon::OutlinedCloud)
                ->columns($cols)
                ->columnSpanFull()
                ->visible(! $isVp)
                ->schema([
                    TextInput::make('account_email')
                        ->label('Email Akun')
                        ->email()
                        ->required(! $isVp)
                        ->maxLength(150),
                    TextInput::make('account_id')
                        ->label('ID Akun Tricefy')
                        ->maxLength(100),
                    TextInput::make('email_password')
                        ->label('Password Email')
                        ->password()
                        ->revealable()
                        ->maxLength(255),
                    TextInput::make('tricefy_password')
                        ->label('Password Tricefy')
                        ->password()
                        ->revealable()
                        ->maxLength(255),
                ]),

            Section::make('Catatan')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->columnSpanFull()
                ->collapsible()
                ->schema([
                    Textarea::make('notes')->hiddenLabel()->rows(2)->autosize(),
                ]),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('product')
            ->paginated(false)
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'installation.room', 'installation.usgUnit.usgModel', 'installation.workstation', 'installation.deliveredWorkstation', 'installation.activeLicense', 'installation.activation',
            ]))
            ->columns([
                TextColumn::make('product')
                    ->label('Produk')
                    ->badge()
                    ->description(fn (InvoiceItem $record) => $record->summary),

                TextColumn::make('installation.room.name')
                    ->label('Ruangan')
                    ->placeholder('-'),

                TextColumn::make('installation.usgUnit.serial_number')
                    ->label('USG')
                    ->fontFamily('mono')
                    ->placeholder('-')
                    ->description(fn (InvoiceItem $record) => $record->installation?->usgUnit?->usgModel?->model),

                TextColumn::make('installation.workstation.asset_code')
                    ->label('PC')
                    ->state(fn (InvoiceItem $record) => $record->installation?->workstation?->display_name)
                    ->fontFamily('mono')
                    ->placeholder('-')
                    ->description(function (InvoiceItem $record) {
                        $installation = $record->installation;
                        $label = $installation?->workstation?->ownership?->getLabel();
                        $delivered = $installation?->deliveredWorkstation;

                        return ($delivered && $delivered->id !== $installation->workstation_id)
                            ? "{$label} · diserahkan {$delivered->display_name}"
                            : $label;
                    }),

                TextColumn::make('detail')
                    ->label('Detail')
                    ->state(fn (InvoiceItem $record) => match (true) {
                        ! $record->installation => null,
                        $record->product === Product::Viewpoint => 'v' . $record->installation->app_version . ' · Site ' . $record->installation->site_id,
                        default => $record->installation->account_email,
                    })
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('license_status')
                    ->label('Lisensi')
                    ->state(fn (InvoiceItem $record) => match (true) {
                        $record->product !== Product::Viewpoint || ! $record->installation => null,
                        ! $record->installation->activeLicense => 'Belum ada',
                        default => $record->installation->activeLicense->type->getLabel(),
                    })
                    ->badge()
                    ->color(fn (InvoiceItem $record) => match ($record->installation?->activeLicense?->type) {
                        LicenseType::Final => 'success',
                        LicenseType::Temporary => 'warning',
                        default => 'danger',
                    })
                    ->description(fn (InvoiceItem $record) => $record->installation?->activeLicense?->type === LicenseType::Temporary
                        ? 'dari ' . $record->installation->activeLicense->source_site_id
                        : null)
                    ->url(fn (InvoiceItem $record) => $record->installation?->activeLicense?->file_url, shouldOpenInNewTab: true)
                    ->placeholder('-'),

                TextColumn::make('activation_status')
                    ->label('Aktivasi')
                    ->state(fn (InvoiceItem $record) => $record->product === Product::Tricefy && $record->installation
                        ? Installation::tricefyStatusLabel($record->installation->tricefy_status)
                        : null)
                    ->badge()
                    ->color(fn (InvoiceItem $record) => Installation::tricefyStatusColor($record->installation?->tricefy_status))
                    ->description(fn (InvoiceItem $record) => $record->installation?->activation
                        ? $record->installation->activation->activated_at?->format('d/m/Y') . ' – ' . $record->installation->activation->expires_at?->format('d/m/Y')
                        : null)
                    ->placeholder('-'),

                TextColumn::make('install_status')
                    ->label('Status')
                    ->state(fn (InvoiceItem $record) => $record->installation
                        ? 'Terinstal ' . $record->installation->installed_at?->format('d/m/Y')
                        : 'Belum diinstal')
                    ->badge()
                    ->color(fn (InvoiceItem $record) => $record->installation ? 'success' : 'warning'),
            ])
            ->recordActions([
                Action::make('install')
                    ->label(fn (InvoiceItem $record) => $record->installation ? 'Ubah' : 'Isi Instalasi')
                    ->icon(fn (InvoiceItem $record) => $record->installation ? Heroicon::OutlinedPencilSquare : Heroicon::OutlinedWrenchScrewdriver)
                    ->color(fn (InvoiceItem $record) => $record->installation ? 'gray' : 'primary')
                    ->modalHeading(fn (InvoiceItem $record) => 'Instalasi ' . $record->product->getLabel())
                    ->modalDescription(fn (InvoiceItem $record) => $record->summary)
                    ->slideOver()
                    ->modalWidth('2xl')
                    ->modalSubmitActionLabel('Simpan Instalasi')
                    ->fillForm(function (InvoiceItem $record): array {
                        $installation = $record->installation;
                        if (! $installation) {
                            return ['installed_at' => now()->toDateString(), 'pc_source' => 'stok'];
                        }
                        $isRs = $installation->workstation?->ownership === PcOwnership::MilikRs;
                        $source = $installation->delivered_workstation_id ? ($isRs ? 'tukar' : 'stok') : ($isRs ? 'rs' : 'ada');

                        return [
                            ...$installation->only([
                                'installed_at', 'room_id', 'usg_unit_id', 'swap_reason', 'swap_reason_note',
                                'app_version', 'site_id',
                                'account_email', 'email_password', 'tricefy_password', 'account_id',
                                'notes',
                            ]),
                            'pc_source' => $source,
                            'room_pc_id' => $source === 'ada' ? $installation->workstation_id : null,
                            'stock_pc_id' => $source === 'stok' ? $installation->workstation_id : $installation->delivered_workstation_id,
                            'rs_pc_id' => in_array($source, ['rs', 'tukar']) ? $installation->workstation_id : null,
                        ];
                    })
                    ->schema(fn (InvoiceItem $record) => $this->installationForm($record))
                    ->action(function (InvoiceItem $record, array $data): void {
                        $invoice = $this->getOwnerRecord();
                        $source = $data['pc_source'] ?? 'stok';
                        $fromStock = $source === 'stok';

                        // PC tempat aplikasi diinstal
                        $data['workstation_id'] = match ($source) {
                            'ada' => $data['room_pc_id'] ?? null,
                            'rs', 'tukar' => $data['rs_pc_id'] ?? null,
                            default => $data['stock_pc_id'] ?? null,
                        };
                        // PC SWIT yang diserahkan ke RS (stok berkurang). PC yang sudah ada di ruangan tidak diserahkan lagi.
                        $data['delivered_workstation_id'] = in_array($source, ['stok', 'tukar']) ? ($data['stock_pc_id'] ?? null) : null;
                        if ($source !== 'tukar') {
                            $data['swap_reason'] = $data['swap_reason_note'] = null;
                        }
                        unset($data['pc_source'], $data['stock_pc_id'], $data['rs_pc_id'], $data['room_pc_id']);

                        DB::transaction(function () use ($record, $data, $invoice, $fromStock) {
                            $roomId = (int) $data['room_id'];
                            $date = (string) $data['installed_at'];

                            static::placeEquipment(UsgUnit::find($data['usg_unit_id'] ?? null), $roomId, $date, $invoice->invoice_number);

                            // PC stok SWIT → pindah ke ruangan & jadi "Diserahkan ke RS" (dua pilihan sama-sama mengurangi stok)
                            static::handOver(Workstation::find($data['delivered_workstation_id']), $roomId, $date, $invoice);

                            // Kosongkan kolom produk lain
                            if ($record->product === Product::Viewpoint) {
                                $data['account_email'] = $data['email_password'] = $data['tricefy_password'] = $data['account_id'] = null;
                            } else {
                                $data['app_version'] = $data['site_id'] = null;
                            }

                            $license = $data['license'] ?? [];
                            unset($data['license']);

                            // Termasuk instalasi yang pernah dihapus/dibatalkan → dipakai lagi (1 item invoice = 1 instalasi)
                            $installation = Installation::withTrashed()->firstOrNew(['invoice_item_id' => $record->getKey()]);
                            $installation->fill([...$data, 'product' => $record->product, 'is_legacy' => false]);
                            $installation->deleted_at = null;
                            $installation->save();

                            // Lisensi ViewPoint diisi langsung di form instalasi (opsional)
                            if ($record->product === Product::Viewpoint && filled($license['file_path'] ?? null)) {
                                LicenseActions::store($installation, [
                                    ...$license,
                                    'issued_at' => $license['issued_at'] ?? $data['installed_at'],
                                ]);
                            }
                        });

                        Notification::make()->title('Data instalasi tersimpan.')->success()->send();
                    }),

                ActivationActions::activateForItem(),
                LicenseActions::uploadForItem(),

                // Aksi tambahan di menu titik tiga (⋮)
                ActionGroup::make([
                    ActivationActions::credentialsForItem(),
                    LicenseActions::historyForItem(),

                Action::make('cancelInstall')
                    ->label('Batalkan')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (InvoiceItem $record) => (bool) $record->installation)
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan data instalasi?')
                    ->modalDescription('Data instalasi produk ini dihapus. Alat USG/PC tetap berada di ruangannya (pindahkan manual bila perlu).')
                    ->action(function (InvoiceItem $record): void {
                        $record->installation?->delete();
                        Notification::make()->title('Data instalasi dibatalkan.')->success()->send();
                    }),
                ]),
            ])
            ->emptyStateHeading('Invoice ini belum punya produk');
    }
}