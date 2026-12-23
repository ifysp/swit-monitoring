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
    public static function form(): array
    {
        return [
            ToggleButtons::make('type')
                ->label('Jenis lisensi')
                ->options(LicenseType::class)
                ->default(LicenseType::Final->value)
                ->inline()
                ->live()
                ->required()
                ->helperText('Sementara = memakai lisensi dari site lain sambil menunggu lisensi asli dari principal.'),

            TextInput::make('source_site_id')
                ->label('Site ID asal lisensi (yang dipinjam)')
                ->placeholder('contoh: 80080 RSAB')
                ->maxLength(100)
                ->visible(fn ($get) => static::isTemporary($get('type')))
                ->required(fn ($get) => static::isTemporary($get('type'))),

            FileUpload::make('file_path')
                ->label('File lisensi')
                ->disk('public')
                ->directory('vp-licenses')
                ->storeFileNamesIn('original_name')
                ->rules(['extensions:lic,zip,txt'])
                ->maxSize(5120)
                ->required()
                ->helperText('Format .lic / .zip / .txt, maks. 5 MB.'),

            DatePicker::make('issued_at')
                ->label('Tanggal dipasang')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->default(now())
                ->maxDate(now())
                ->required(),

            DatePicker::make('valid_until')
                ->label('Berlaku sampai')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->default('2099-12-31'),

            Textarea::make('notes')->label('Catatan')->rows(2),
        ];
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
            ->label(fn (InvoiceItem $record) => $record->installation?->activeLicense ? 'Ganti lisensi' : 'Upload lisensi')
            ->icon(Heroicon::OutlinedKey)
            ->color(fn (InvoiceItem $record) => $record->installation?->activeLicense?->type === LicenseType::Final ? 'gray' : 'warning')
            ->visible(fn (InvoiceItem $record) => $record->product === Product::Viewpoint && $record->installation !== null)
            ->modalHeading('Lisensi ViewPoint')
            ->modalDescription(fn (InvoiceItem $record) => 'Site ID instalasi: ' . ($record->installation?->site_id ?? '-'))
            ->modalWidth('2xl')
            ->modalSubmitActionLabel('Simpan lisensi')
            ->schema(static::form())
            ->action(function (InvoiceItem $record, array $data): void {
                static::store($record->installation, $data);
                Notification::make()->title('Lisensi tersimpan.')->success()->send();
            });
    }

    public static function historyForItem(): Action
    {
        return Action::make('licenseHistory')
            ->label('Riwayat lisensi')
            ->icon(Heroicon::OutlinedClock)
            ->color('gray')
            ->visible(fn (InvoiceItem $record) => $record->product === Product::Viewpoint && $record->installation?->licenses()->exists())
            ->modalHeading('Riwayat lisensi')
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
            ->label(fn (Installation $record) => $record->activeLicense ? 'Ganti lisensi' : 'Upload lisensi')
            ->icon(Heroicon::OutlinedKey)
            ->color(fn (Installation $record) => $record->activeLicense?->type === LicenseType::Final ? 'gray' : 'warning')
            ->visible(fn (Installation $record) => $record->isViewpoint())
            ->modalHeading('Lisensi ViewPoint')
            ->modalDescription(fn (Installation $record) => 'Site ID instalasi: ' . ($record->site_id ?? '-'))
            ->modalWidth('2xl')
            ->modalSubmitActionLabel('Simpan lisensi')
            ->schema(static::form())
            ->action(function (Installation $record, array $data): void {
                static::store($record, $data);
                Notification::make()->title('Lisensi tersimpan.')->success()->send();
            });
    }

    public static function historyForInstallation(): Action
    {
        return Action::make('licenseHistory')
            ->label('Riwayat lisensi')
            ->icon(Heroicon::OutlinedClock)
            ->color('gray')
            ->visible(fn (Installation $record) => $record->isViewpoint() && $record->licenses()->exists())
            ->modalHeading('Riwayat lisensi')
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
            ->label('Ganti ke final')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (VpLicense $record) => $record->is_active && $record->type === LicenseType::Temporary)
            ->modalHeading('Ganti dengan lisensi final')
            ->modalDescription(fn (VpLicense $record) => 'Site ID instalasi: ' . ($record->installation?->site_id ?? '-'))
            ->modalWidth('2xl')
            ->fillForm(fn () => [
                'type' => LicenseType::Final->value,
                'issued_at' => now()->toDateString(),
                'valid_until' => '2099-12-31',
            ])
            ->schema(static::form())
            ->action(function (VpLicense $record, array $data): void {
                static::store($record->installation, $data);
                Notification::make()->title('Lisensi final tersimpan. Lisensi sementara dinonaktifkan.')->success()->send();
            });
    }
}