<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

// File: app/Filament/Resources/Invoices/RelationManagers/InstallationsRelationManager.php  (GANTI SELURUH ISI — versi R-03)
// Tabel "Instalasi" di halaman detail invoice: 1 baris = 1 produk (item invoice).
// ATURAN: closure Filament memakai nama parameter bawaan ($query, $record, $state, $get, $set, $data).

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
                ->where(fn (Builder $w2) => $w2->inStock())
                ->when($roomId, fn (Builder $w2) => $w2->orWhere(fn (Builder $w3) => $w3
                    ->where('room_id', $roomId)
                    ->where('ownership', PcOwnership::Diserahkan->value)))
                ->when($selectedId, fn (Builder $w2) => $w2->orWhere('id', $selectedId)))
            ->orderBy('asset_code')
            ->get()
            ->mapWithKeys(fn (Workstation $pc) => [
                $pc->id => $pc->label . ($pc->room_id ? '  [sudah di ruangan ini]' : '  [stok gudang]'),
            ])
            ->all();
    }

    /** Pilihan PC milik RS di ruangan ini + yang sedang dipilih. */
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
                ->label('Serial number (SN)')
                ->helperText('Ketik persis seperti di label mesin.')
                ->required()
                ->maxLength(100)
                ->unique(table: 'usg_units', column: 'serial_number')
                ->validationMessages(['unique' => 'SN ini sudah terdaftar — pilih dari daftar.']),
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
            TextInput::make('hostname')->label('Hostname / nama PC')->required()->maxLength(100),
            TextInput::make('serial_number')->label('Serial number')->maxLength(100)
                ->unique(table: 'workstations', column: 'serial_number'),
            ...WorkstationResource::specFields(),
            WorkstationResource::drivesField(withRelationship: false),
            TextInput::make('ip_address')->label('IP address')->ip()->maxLength(45),
            TextInput::make('remote_id')->label('AnyDesk / TeamViewer ID')->maxLength(100),
        ];
    }

    public static function createRsPc(array $data, $roomId, string $ownership = 'milik_rs'): int
    {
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

        return [
            Section::make('Lokasi & perangkat')
                ->columns(2)
                ->schema([
                    DatePicker::make('installed_at')
                        ->label('Tanggal instalasi')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->default(now())
                        ->minDate(fn () => $this->getOwnerRecord()->invoice_date)
                        ->maxDate(now())
                        ->required()
                        ->helperText(fn () => 'Tidak boleh sebelum tanggal invoice (' . $this->getOwnerRecord()->invoice_date?->format('d/m/Y') . ').'),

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
                        ->afterStateUpdated(function ($set) {
                            $set('usg_unit_id', null);
                            $set('rs_pc_id', null);
                        })
                        // tambah ruangan baru langsung dari sini
                        ->createOptionForm([
                            TextInput::make('name')->label('Nama ruangan')->required()->maxLength(150),
                            TextInput::make('location')->label('Lokasi')->maxLength(150),
                        ])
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
                        ->placeholder(fn ($get) => $get('room_id') ? 'Pilih SN' : 'Pilih ruangan dulu')
                        ->helperText('Cocokkan dengan SN di label mesin. Belum terdaftar? Klik ikon + untuk menambah USG (model & SN) — langsung tercatat milik RS di ruangan ini.')
                        ->createOptionForm(static::newUsgForm())
                        ->createOptionModalHeading('Tambah alat USG')
                        ->createOptionUsing(fn (array $data, $get) => static::createUsg($data, $get('room_id'))),

                    // ---------- PC tempat instal ----------
                    ToggleButtons::make('pc_source')
                        ->label('PC yang dipakai')
                        ->options([
                            'stok' => 'PC dari stok SWIT',
                            'rs' => 'PC milik RS',
                        ])
                        ->default('stok')
                        ->inline()
                        ->live()
                        ->required()
                        ->columnSpanFull(),

                    Select::make('stock_pc_id')
                        ->label(fn ($get) => $get('pc_source') === 'rs' ? 'PC SWIT yang tetap diserahkan' : 'PC SWIT')
                        ->options(fn ($get) => static::switPcOptions($get('room_id'), $get('stock_pc_id')))
                        ->searchable()
                        ->required()
                        ->placeholder('Pilih dari stok gudang')
                        ->helperText(fn ($get) => $get('pc_source') === 'rs'
                            ? 'PC stok tetap dikirim & jadi milik RS (stok berkurang), meski ViewPoint dipasang di PC RS di bawah.'
                            : 'PC stok otomatis dipindah ke ruangan ini & berstatus "Diserahkan ke RS".')
                        ->columnSpanFull(),

                    Select::make('rs_pc_id')
                        ->label('PC milik RS')
                        ->options(fn ($get) => static::rsPcOptions($get('room_id'), $get('rs_pc_id')))
                        ->searchable()
                        ->visible(fn ($get) => $get('pc_source') === 'rs')
                        ->required(fn ($get) => $get('pc_source') === 'rs')
                        ->disabled(fn ($get) => blank($get('room_id')))
                        ->placeholder(fn ($get) => $get('room_id') ? 'Pilih PC RS' : 'Pilih ruangan dulu')
                        ->helperText('Belum terdaftar? Klik ikon + untuk menambah PC milik RS beserta spesifikasinya.')
                        ->createOptionForm(static::newRsPcForm())
                        ->createOptionModalHeading('PC milik RS')
                        ->createOptionUsing(fn (array $data, $get) => static::createRsPc($data, $get('room_id')))
                        ->columnSpanFull(),
                ]),

            Section::make('ViewPoint 6')
                ->columns(2)
                ->visible($isVp)
                ->schema([
                    TextInput::make('app_version')
                        ->label('Versi aplikasi')
                        ->placeholder('14.5')
                        ->datalist(['14.5', '14.4', '14.3', '6.14'])
                        ->required($isVp)
                        ->maxLength(30),
                    TextInput::make('site_id')
                        ->label('Site ID')
                        ->placeholder('90090 DWS')
                        ->required($isVp)
                        ->maxLength(100)
                        ->helperText('File lisensi (.lic) diupload di tahap Lisensi (T-10).'),
                ]),

            Section::make('Akun Tricefy')
                ->description('Password disimpan terenkripsi.')
                ->columns(2)
                ->visible(! $isVp)
                ->schema([
                    TextInput::make('account_email')
                        ->label('Email akun')
                        ->email()
                        ->required(! $isVp)
                        ->maxLength(150),
                    TextInput::make('account_id')
                        ->label('ID akun Tricefy')
                        ->maxLength(100),
                    TextInput::make('email_password')
                        ->label('Password email')
                        ->password()
                        ->revealable()
                        ->maxLength(255),
                    TextInput::make('tricefy_password')
                        ->label('Password Tricefy')
                        ->password()
                        ->revealable()
                        ->maxLength(255),
                ]),

            Textarea::make('notes')->label('Catatan instalasi')->rows(2),
        ];
    }

    // ================= TABEL =================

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
                    ->label(fn (InvoiceItem $record) => $record->installation ? 'Ubah' : 'Isi instalasi')
                    ->icon(fn (InvoiceItem $record) => $record->installation ? Heroicon::OutlinedPencilSquare : Heroicon::OutlinedWrenchScrewdriver)
                    ->color(fn (InvoiceItem $record) => $record->installation ? 'gray' : 'primary')
                    ->modalHeading(fn (InvoiceItem $record) => 'Instalasi ' . $record->product->getLabel())
                    ->modalDescription(fn (InvoiceItem $record) => $record->summary)
                    ->modalWidth('3xl')
                    ->modalSubmitActionLabel('Simpan instalasi')
                    ->fillForm(function (InvoiceItem $record): array {
                        $installation = $record->installation;
                        if (! $installation) {
                            return ['installed_at' => now()->toDateString(), 'pc_source' => 'stok'];
                        }
                        $isRs = $installation->workstation?->ownership === PcOwnership::MilikRs;

                        return [
                            ...$installation->only([
                                'installed_at', 'room_id', 'usg_unit_id',
                                'app_version', 'site_id',
                                'account_email', 'email_password', 'tricefy_password', 'account_id',
                                'notes',
                            ]),
                            'pc_source' => $isRs ? 'rs' : 'stok',
                            'stock_pc_id' => $installation->delivered_workstation_id ?? ($isRs ? null : $installation->workstation_id),
                            'rs_pc_id' => $isRs ? $installation->workstation_id : null,
                        ];
                    })
                    ->schema(fn (InvoiceItem $record) => $this->installationForm($record))
                    ->action(function (InvoiceItem $record, array $data): void {
                        $invoice = $this->getOwnerRecord();
                        $fromStock = ($data['pc_source'] ?? 'stok') === 'stok';

                        // PC tempat aplikasi diinstal
                        $data['workstation_id'] = $fromStock ? ($data['stock_pc_id'] ?? null) : ($data['rs_pc_id'] ?? null);
                        // PC SWIT yang diserahkan ke RS — selalu ada (stok berkurang), juga saat aplikasi dipasang di PC RS
                        $data['delivered_workstation_id'] = $data['stock_pc_id'] ?? null;
                        unset($data['pc_source'], $data['stock_pc_id'], $data['rs_pc_id']);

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

                            Installation::updateOrCreate(
                                ['invoice_item_id' => $record->getKey()],
                                [...$data, 'product' => $record->product, 'is_legacy' => false],
                            );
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