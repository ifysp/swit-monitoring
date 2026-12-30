<?php

namespace App\Filament\Support;

// File: app/Filament/Support/LicenseActions.php  (FILE BARU — di folder app/Filament/Support, sama dengan EquipmentFields)
// Form & aksi lisensi ViewPoint, dipakai di tabel Instalasi (detail invoice) dan menu Lisensi ViewPoint.
// ATURAN: closure Filament memakai nama parameter bawaan ($query, $record, $state, $get, $set, $data).

use App\Enums\LicenseType;
use App\Enums\Product;
use App\Models\Installation;
use App\Models\InvoiceItem;
use App\Models\VpLicense;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LicenseActions
{
    /** Isian form upload lisensi. */
    /** Form lisensi ViewPoint. $optional = true dipakai di form instalasi (boleh dikosongkan). */
    public static function form(bool $optional = false): array
    {
        $cols = ['default' => 1, 'md' => 2];

        return [
            \Filament\Schemas\Components\Grid::make($cols)->columnSpanFull()->schema([
                ToggleButtons::make('type')
                    ->label('Jenis Lisensi')
                    ->options(LicenseType::class)
                    ->default(LicenseType::Final->value)
                    ->inline()
                    ->live()
                    ->required(! $optional),

                TextInput::make('source_site_id')
                    ->label('Site ID Asal Lisensi')
                    ->maxLength(100)
                    ->visible(fn ($get) => static::isTemporary($get('type')))
                    ->required(fn ($get) => static::isTemporary($get('type')) && (! $optional || filled($get('file_path')))),

                FileUpload::make('file_path')
                    ->label('File Lisensi (.lic / .zip / .txt)')
                    ->disk('public')
                    ->directory('vp-licenses')
                    ->storeFileNamesIn('original_name')
                    ->rules(['extensions:lic,zip,txt'])
                    ->maxSize(5120)
                    ->live()
                    // Isi otomatis dari isi file .lic begitu file dipilih
                    ->afterStateUpdated(function ($state, $set, $get) use ($optional) {
                        $file = collect(is_array($state) ? $state : [$state])->first();
                        if (! $file instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile) {
                            return;
                        }
                        $info = static::parseLicense((string) @file_get_contents($file->getRealPath()));
                        if ($info['start'] ?? null) {
                            $set('issued_at', $info['start']);
                        }
                        if ($info['expiry'] ?? null) {
                            $set('valid_until', $info['expiry']);
                        }
                        if (($info['site_id'] ?? null) && static::isTemporary($get('type'))) {
                            $set('source_site_id', $info['site_id']);
                        }
                        // Form instalasi: Site ID kosong → diisi dari file
                        if ($optional && ($info['site_id'] ?? null) && blank($get('../site_id'))) {
                            $set('../site_id', $info['site_id']);
                        }
                    })
                    ->required(! $optional)
                    ->columnSpanFull(),

                DatePicker::make('issued_at')
                    ->label('Tanggal Dipasang')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->default(now())
                    ->required(! $optional),

                DatePicker::make('valid_until')
                    ->label('Berlaku Sampai')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->default('2099-12-31'),

                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]),
        ];
    }

    /** Ambil Site ID & tanggal dari file lisensi ViewPoint (.lic berformat XML). File lain diabaikan. */
    public static function readLicenseFile(?string $path): array
    {
        try {
            if (! $path || ! \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                return [];
            }
            return static::parseLicense((string) \Illuminate\Support\Facades\Storage::disk('public')->get($path));
        } catch (\Throwable) {
            return [];
        }
    }

    /** Isi file lisensi ViewPoint (XML <VPLicense>) → Site ID, tanggal mulai & berakhir. */
    public static function parseLicense(string $content): array
    {
        try {
            $xml = @simplexml_load_string($content, options: LIBXML_NONET);
            if (! $xml || $xml->getName() !== 'VPLicense') {
                return [];
            }
            $date = fn ($value) => preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string) $value)) ? trim((string) $value) : null;

            return array_filter([
                'site_id' => trim((string) $xml->SiteID) ?: null,
                'start' => $date($xml->StartDate),
                'expiry' => $date($xml->ExpiryDate),
                'order_id' => trim((string) $xml->OrderId) ?: null,
            ]);
        } catch (\Throwable) {
            return [];
        }
    }

    protected static function isTemporary(mixed $value): bool
    {
        return ($value instanceof LicenseType ? $value->value : $value) === LicenseType::Temporary->value;
    }

    /** Simpan lisensi baru sebagai lisensi aktif; lisensi aktif sebelumnya dinonaktifkan (tetap jadi riwayat). */
    public static function store(Installation $installation, array $data): VpLicense
    {
        if (! static::isTemporary($data['type'] ?? null)) {
            $data['source_site_id'] = null;
        }

        // Baca isi file .lic (XML <VPLicense>): tanggal berakhir diambil dari ExpiryDate
        $info = static::readLicenseFile($data['file_path'] ?? null);
        if ($info['expiry'] ?? null) {
            $data['valid_until'] = $info['expiry'];
        }
        $siteId = $info['site_id'] ?? null;
        if ($siteId && $installation->site_id
            && strtoupper(preg_replace('/\s+/', '', $siteId)) !== strtoupper(preg_replace('/\s+/', '', $installation->site_id))
            && ! static::isTemporary($data['type'] ?? null)) {
            Notification::make()
                ->title('Site ID Di File Lisensi Berbeda')
                ->body("File: {$siteId} · Instalasi: {$installation->site_id}")
                ->warning()->persistent()->send();
        }

        return DB::transaction(function () use ($installation, $data) {
            $installation->licenses()->where('is_active', true)->update(['is_active' => false]);

            return $installation->licenses()->create([
                ...$data,
                'is_active' => true,
                'user_id' => Auth::id(),
            ]);
        });
    }

    // ================= Aksi untuk tabel Instalasi (record = InvoiceItem) =================

    public static function uploadForItem(): Action
    {
        return Action::make('license')
            ->label(fn (InvoiceItem $record) => $record->installation?->activeLicense ? 'Ganti Lisensi' : 'Upload Lisensi')
            ->icon(Heroicon::OutlinedKey)
            ->color(fn (InvoiceItem $record) => $record->installation?->activeLicense?->type === LicenseType::Final ? 'gray' : 'warning')
            ->visible(fn (InvoiceItem $record) => $record->product === Product::Viewpoint && $record->installation !== null)
            ->modalHeading('Lisensi ViewPoint')
            ->modalDescription(fn (InvoiceItem $record) => 'Site ID: ' . ($record->installation?->site_id ?? '-'))
            ->modalWidth('2xl')
            ->modalSubmitActionLabel('Simpan Lisensi')
            ->schema(static::form())
            ->action(function (InvoiceItem $record, array $data): void {
                static::store($record->installation, $data);
                Notification::make()->title('Lisensi tersimpan.')->success()->send();
            });
    }

    public static function downloadForItem(): Action
    {
        return Action::make('licenseDownload')
            ->label('Download Lisensi')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->visible(fn (InvoiceItem $record) => (bool) $record->installation?->activeLicense?->file_path)
            ->url(fn (InvoiceItem $record) => $record->installation?->activeLicense?->download_url);
    }

    public static function historyForItem(): Action
    {
        return Action::make('licenseHistory')
            ->label('Riwayat Lisensi')
            ->icon(Heroicon::OutlinedClock)
            ->color('gray')
            ->visible(fn (InvoiceItem $record) => $record->product === Product::Viewpoint && $record->installation?->licenses()->exists())
            ->modalHeading('Riwayat Lisensi')
            ->modalWidth('4xl')
            ->modalContent(fn (InvoiceItem $record) => view('filament.license-history', [
                'licenses' => $record->installation->licenses()->with('user')->get(),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    // ================= Aksi untuk tabel instalasi customer (record = Installation) =================

    public static function uploadForInstallation(): Action
    {
        return Action::make('license')
            ->label(fn (Installation $record) => $record->activeLicense ? 'Ganti Lisensi' : 'Upload Lisensi')
            ->icon(Heroicon::OutlinedKey)
            ->color(fn (Installation $record) => $record->activeLicense?->type === LicenseType::Final ? 'gray' : 'warning')
            ->visible(fn (Installation $record) => $record->isViewpoint())
            ->modalHeading('Lisensi ViewPoint')
            ->modalDescription(fn (Installation $record) => 'Site ID: ' . ($record->site_id ?? '-'))
            ->modalWidth('2xl')
            ->modalSubmitActionLabel('Simpan Lisensi')
            ->schema(static::form())
            ->action(function (Installation $record, array $data): void {
                static::store($record, $data);
                Notification::make()->title('Lisensi tersimpan.')->success()->send();
            });
    }

    public static function downloadForInstallation(): Action
    {
        return Action::make('licenseDownload')
            ->label('Download Lisensi')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->visible(fn (Installation $record) => (bool) $record->activeLicense?->file_path)
            ->url(fn (Installation $record) => $record->activeLicense?->download_url);
    }

    public static function historyForInstallation(): Action
    {
        return Action::make('licenseHistory')
            ->label('Riwayat Lisensi')
            ->icon(Heroicon::OutlinedClock)
            ->color('gray')
            ->visible(fn (Installation $record) => $record->isViewpoint() && $record->licenses()->exists())
            ->modalHeading('Riwayat Lisensi')
            ->modalWidth('4xl')
            ->modalContent(fn (Installation $record) => view('filament.license-history', [
                'licenses' => $record->licenses()->with('user')->get(),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    // ================= Aksi untuk menu Lisensi ViewPoint (record = VpLicense) =================

    public static function replaceWithFinal(): Action
    {
        return Action::make('replaceWithFinal')
            ->label('Ganti Ke Final')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (VpLicense $record) => $record->is_active && $record->type === LicenseType::Temporary)
            ->modalHeading('Ganti Ke Lisensi Final')
            ->modalDescription(fn (VpLicense $record) => 'Site ID: ' . ($record->installation?->site_id ?? '-'))
            ->modalWidth('2xl')
            ->fillForm(fn () => [
                'type' => LicenseType::Final->value,
                'issued_at' => now()->toDateString(),
                'valid_until' => '2099-12-31',
            ])
            ->schema(static::form())
            ->action(function (VpLicense $record, array $data): void {
                static::store($record->installation, $data);
                Notification::make()->title('Lisensi Final Tersimpan')->success()->send();
            });
    }
}