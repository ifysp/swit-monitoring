<?php

namespace App\Filament\Resources\Customers\RelationManagers;

// File: app/Filament/Resources/Customers/RelationManagers/InstallationsRelationManager.php  (FILE BARU — R-03)
// Tab "Instalasi" di detail customer: semua instalasi (dari invoice & data lama).
// Tombol "Catat instalasi lama" untuk site yang sudah terpasang sebelum sistem ini ada —
// tanpa membuat PO/invoice, tidak masuk penagihan/penjualan, tapi tetap terpantau.
// ATURAN: closure Filament memakai nama parameter bawaan ($query, $record, $state, $get, $set, $data).

use App\Enums\PcOwnership;
use App\Enums\Product;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Invoices\RelationManagers\InstallationsRelationManager as InvoiceInstallations;
use App\Filament\Support\ActivationActions;
use App\Filament\Support\LicenseActions;
use App\Models\Installation;
use App\Models\Room;
use App\Models\UsgUnit;
use App\Models\Workstation;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class InstallationsRelationManager extends RelationManager
{
    protected static string $relationship = 'installations';

    protected static ?string $title = 'Instalasi';

    public function isReadOnly(): bool
    {
        return false;
    }

    // ================= PILIHAN =================

    protected function roomOptions(): array
    {
        return $this->getOwnerRecord()->rooms()->orderBy('name')->pluck('name', 'id')->all();
    }

    /** USG di ruangan ini + USG yang belum punya lokasi + yang sedang dipilih. */
    protected static function usgOptions(?int $roomId, ?int $selectedId): array
    {
        return InvoiceInstallations::usgOptions($roomId, $selectedId);
    }

    /** Semua PC di ruangan ini (milik RS / SWIT yang diserahkan) + stok gudang + yang sedang dipilih. */
    protected static function pcOptions(?int $roomId, ?int $selectedId): array
    {
        return Workstation::query()
            ->with('drives')
            ->where(fn (Builder $query) => $query
                ->when($roomId, fn (Builder $inRoom) => $inRoom->where('room_id', $roomId))
                ->orWhere(fn (Builder $stock) => $stock->where('ownership', PcOwnership::StokSwit->value)->whereNull('room_id'))
                ->when($selectedId, fn (Builder $selected) => $selected->orWhere('id', $selectedId)))
            ->orderBy('asset_code')
            ->get()
            ->mapWithKeys(fn (Workstation $pc) => [$pc->id => $pc->label . ($pc->room_id ? '' : '  (stok gudang)')])
            ->all();
    }

    // ================= FORM INSTALASI LAMA =================

    protected function legacyForm(): array
    {
        return [
            Section::make('Data lama')
                ->description('Untuk site yang sudah terpasang sebelum memakai sistem ini. Tidak perlu membuat PO/invoice, tidak masuk penagihan & laporan penjualan.')
                ->columns(2)
                ->schema([
                    ToggleButtons::make('product')
                        ->label('Produk')
                        ->options(Product::class)
                        ->inline()
                        ->required()
                        ->live()
                        ->columnSpanFull(),
                    DatePicker::make('installed_at')
                        ->label('Tanggal instalasi')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->maxDate(now())
                        ->required()
                        ->helperText('Boleh tanggal perkiraan bila tidak tahu pasti.'),
                    TextInput::make('legacy_reference')
                        ->label('No. PO / invoice lama (opsional)')
                        ->placeholder('mis. PO-123/RS/2023')
                        ->maxLength(150),
                ]),

            Section::make('Lokasi & perangkat')
                ->columns(2)
                ->schema([
                    Select::make('room_id')
                        ->label('Ruangan')
                        ->options(fn () => $this->roomOptions())
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function ($set) {
                            $set('usg_unit_id', null);
                            $set('workstation_id', null);
                        })
                        ->createOptionForm([
                            TextInput::make('name')->label('Nama ruangan')->required()->maxLength(100),
                            TextInput::make('location')->label('Lokasi / lantai')->maxLength(150),
                        ])
                        ->createOptionModalHeading('Tambah ruangan')
                        ->createOptionUsing(fn (array $data) => $this->getOwnerRecord()->rooms()->create([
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
                        ->helperText('Belum terdaftar? Klik + lalu isi model & SN sesuai label mesin.')
                        ->createOptionForm(InvoiceInstallations::newUsgForm())
                        ->createOptionModalHeading('Tambah alat USG')
                        ->createOptionUsing(fn (array $data, $get) => InvoiceInstallations::createUsg($data, $get('room_id'))),

                    Select::make('workstation_id')
                        ->label('PC tempat instal')
                        ->options(fn ($get) => static::pcOptions($get('room_id'), $get('workstation_id')))
                        ->searchable()
                        ->disabled(fn ($get) => blank($get('room_id')))
                        ->placeholder(fn ($get) => $get('room_id') ? 'Pilih PC' : 'Pilih ruangan dulu')
                        ->helperText('Belum terdaftar? Klik + untuk mencatat PC beserta spesifikasinya.')
                        ->createOptionForm([
                            ToggleButtons::make('pc_owner')
                                ->label('PC ini')
                                ->options([
                                    'milik_rs' => 'PC milik RS',
                                    'diserahkan' => 'PC dari SWIT (dulu diserahkan)',
                                ])
                                ->default('milik_rs')
                                ->inline()
                                ->required(),
                            ...InvoiceInstallations::newRsPcForm(),
                        ])
                        ->createOptionModalHeading('Catat PC')
                        ->createOptionAction(fn (Action $action) => $action->modalWidth('3xl'))
                        ->createOptionUsing(function (array $data, $get) {
                            $owner = $data['pc_owner'] ?? 'milik_rs';
                            unset($data['pc_owner']);

                            // PC dari SWIT dapat No. PC otomatis (PC-xxxx)
                            return InvoiceInstallations::createRsPc($data, $get('room_id'), $owner);
                        })
                        ->columnSpanFull(),
                ]),

            Section::make('ViewPoint 6')
                ->columns(2)
                ->visible(fn ($get) => $get('product') === Product::Viewpoint->value || $get('product') === Product::Viewpoint)
                ->schema([
                    TextInput::make('app_version')->label('Versi aplikasi')->placeholder('14.5')->datalist(['14.5', '14.4', '14.3', '6.14'])->maxLength(30),
                    TextInput::make('site_id')->label('Site ID')->maxLength(50),
                ]),

            Section::make('Tricefy')
                ->columns(2)
                ->visible(fn ($get) => $get('product') === Product::Tricefy->value || $get('product') === Product::Tricefy)
                ->schema([
                    TextInput::make('account_email')->label('Email akun')->email()->maxLength(150),
                    TextInput::make('account_id')->label('Account ID')->maxLength(100),
                    TextInput::make('email_password')->label('Password email')->password()->revealable()->maxLength(150),
                    TextInput::make('tricefy_password')->label('Password Tricefy')->password()->revealable()->maxLength(150),
                    TextInput::make('contract_years')
                        ->label('Masa kontrak (tahun)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(10)
                        ->helperText('Dipakai menghitung tanggal berakhir saat isi aktivasi.'),
                ]),

            Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
        ];
    }

    protected function saveLegacy(array $data, ?Installation $installation = null): void
    {
        $isVp = ($data['product'] instanceof Product ? $data['product'] : Product::from($data['product'])) === Product::Viewpoint;

        if ($isVp) {
            $data['account_email'] = $data['email_password'] = $data['tricefy_password'] = $data['account_id'] = $data['contract_years'] = null;
        } else {
            $data['app_version'] = $data['site_id'] = null;
        }

        // Password kosong saat ubah = tidak diganti
        if ($installation) {
            foreach (['email_password', 'tricefy_password'] as $field) {
                if (blank($data[$field] ?? null)) {
                    unset($data[$field]);
                }
            }
        }

        DB::transaction(function () use ($data, $installation) {
            $roomId = (int) $data['room_id'];
            $date = (string) $data['installed_at'];

            // Alat yang belum berlokasi dipindah ke ruangan ini (tercatat di riwayat)
            foreach ([UsgUnit::find($data['usg_unit_id'] ?? null), Workstation::find($data['workstation_id'] ?? null)] as $equipment) {
                if ($equipment && (int) $equipment->room_id !== $roomId) {
                    $equipment->moveTo($roomId, $date, 'Pendataan instalasi lama');
                }
            }

            // PC stok SWIT yang dipilih → tercatat sudah diserahkan ke RS
            $pc = Workstation::find($data['workstation_id'] ?? null);
            if ($pc && $pc->ownership === PcOwnership::StokSwit) {
                $pc->forceFill(['ownership' => PcOwnership::Diserahkan->value, 'handed_over_at' => $pc->handed_over_at ?? $date])->save();
            }

            $payload = [...$data, 'is_legacy' => true, 'invoice_item_id' => null];

            if ($installation) {
                $installation->update($payload);
            } else {
                Installation::create($payload);
            }
        });

        Notification::make()->title('Instalasi lama tersimpan.')->success()->send();
    }

    // ================= TABEL =================

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('site_id')
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'room', 'usgUnit.usgModel', 'workstation', 'invoiceItem.invoice', 'activeLicense', 'activation',
            ]))
            ->defaultSort('installed_at', 'desc')
            ->columns([
                TextColumn::make('product')
                    ->label('Produk')
                    ->badge()
                    ->description(fn (Installation $record) => $record->source_label),
                TextColumn::make('room.name')->label('Ruangan'),
                TextColumn::make('usgUnit.serial_number')
                    ->label('USG')
                    ->description(fn (Installation $record) => $record->usgUnit?->usgModel?->full_name)
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('workstation.asset_code')
                    ->label('PC')
                    ->state(fn (Installation $record) => $record->workstation?->display_name)
                    ->description(fn (Installation $record) => $record->workstation?->ownership?->getLabel())
                    ->placeholder('-'),
                TextColumn::make('detail')
                    ->label('ViewPoint / Tricefy')
                    ->state(fn (Installation $record) => $record->isViewpoint()
                        ? trim('Site ' . ($record->site_id ?? '-') . ' · v' . ($record->app_version ?? '-'))
                        : ($record->account_email ?? '-'))
                    ->description(fn (Installation $record) => $record->isViewpoint()
                        ? ($record->activeLicense ? 'Lisensi: ' . $record->activeLicense->type?->getLabel() : 'Belum ada lisensi')
                        : Installation::tricefyStatusLabel($record->tricefy_status)),
                TextColumn::make('installed_at')->label('Tgl instalasi')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('product')->label('Produk')->options(Product::class),
                TernaryFilter::make('is_legacy')->label('Sumber')->trueLabel('Data lama')->falseLabel('Dari invoice'),
            ])
            ->headerActions([
                Action::make('addLegacy')
                    ->label('Catat instalasi lama')
                    ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
                    ->modalHeading('Catat instalasi lama')
                    ->modalWidth('4xl')
                    ->modalSubmitActionLabel('Simpan')
                    ->fillForm(fn () => ['installed_at' => now()->toDateString(), 'product' => Product::Viewpoint->value])
                    ->schema(fn () => $this->legacyForm())
                    ->action(fn (array $data) => $this->saveLegacy($data)),
            ])
            ->recordActions([
                LicenseActions::uploadForInstallation(),
                ActivationActions::activateForInstallation()
                    ->visible(fn (Installation $record) => ! $record->isViewpoint()),
                ActionGroup::make([
                    Action::make('editLegacy')
                        ->label('Ubah data lama')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->visible(fn (Installation $record) => $record->is_legacy)
                        ->modalHeading('Ubah instalasi lama')
                        ->modalWidth('4xl')
                        ->fillForm(fn (Installation $record) => [
                            ...$record->only([
                                'product', 'installed_at', 'legacy_reference', 'room_id', 'usg_unit_id', 'workstation_id',
                                'app_version', 'site_id', 'account_email', 'account_id', 'contract_years', 'notes',
                            ]),
                            'product' => $record->product?->value,
                        ])
                        ->schema(fn () => $this->legacyForm())
                        ->action(fn (Installation $record, array $data) => $this->saveLegacy($data, $record)),
                    Action::make('openInvoice')
                        ->label('Buka invoice')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->visible(fn (Installation $record) => ! $record->is_legacy && $record->invoiceItem?->invoice_id)
                        ->url(fn (Installation $record) => InvoiceResource::getUrl('view', ['record' => $record->invoiceItem->invoice_id])),
                    LicenseActions::historyForInstallation(),
                    ActivationActions::credentialsForInstallation()
                        ->visible(fn (Installation $record) => ! $record->isViewpoint()),
                    DeleteAction::make()
                        ->label('Hapus data lama')
                        ->visible(fn (Installation $record) => $record->is_legacy)
                        ->modalDescription('Data instalasi lama ini (beserta lisensi & aktivasinya) akan dihapus. Alat USG & PC tetap ada.'),
                ]),
            ])
            ->emptyStateHeading('Belum ada instalasi')
            ->emptyStateDescription('Instalasi dari invoice muncul otomatis. Site lama? Klik "Catat instalasi lama".');
    }
}
