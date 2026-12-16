<?php

namespace App\Filament\Support;

// File: app/Filament/Support/ActivationActions.php  (FILE BARU — di app/Filament/Support)
// Aksi Aktivasi & Lihat kredensial Tricefy. Dipakai di tabel Instalasi (record = InvoiceItem)
// dan menu Akun Tricefy (record = Installation).
// ATURAN: closure Filament memakai nama parameter bawaan ($query, $record, $state, $get, $set, $data).

use App\Enums\Product;
use App\Models\Installation;
use App\Models\InvoiceItem;
use App\Models\TricefyActivation;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class ActivationActions
{
    /** Hitung tanggal berakhir: mulai + N tahun - 1 hari. Contoh 24/11/2026 + 3 th = 23/11/2029. */
    public static function expiryFor(?string $activatedAt, ?int $years): ?string
    {
        if (! $activatedAt || ! $years) {
            return null;
        }

        return Carbon::parse($activatedAt)->addYears($years)->subDay()->toDateString();
    }

    protected static function form(Installation $installation): array
    {
        $years = $installation->invoiceItem?->contract_years;

        return [
            DatePicker::make('activated_at')
                ->label('Tanggal aktivasi (mulai kontrak)')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->minDate($installation->installed_at)
                ->maxDate(now())
                ->required()
                ->live()
                ->afterStateUpdated(fn ($state, $set) => $set('expires_at', static::expiryFor($state, $years)))
                ->helperText('Tidak boleh sebelum tanggal instalasi (' . $installation->installed_at?->format('d/m/Y') . ').'),

            DatePicker::make('expires_at')
                ->label('Berakhir')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->required()
                ->afterOrEqual('activated_at')
                ->helperText($years
                    ? "Otomatis dari masa kontrak {$years} tahun. Bisa diubah bila berbeda."
                    : 'Masa kontrak belum diisi di invoice — isi tanggal berakhir manual.'),

            Textarea::make('notes')->label('Catatan')->rows(2),
        ];
    }

    protected static function fill(Installation $installation): array
    {
        if ($installation->activation) {
            return $installation->activation->only(['activated_at', 'expires_at', 'notes']);
        }

        $start = now()->toDateString();

        return [
            'activated_at' => $start,
            'expires_at' => static::expiryFor($start, $installation->invoiceItem?->contract_years),
        ];
    }

    protected static function store(Installation $installation, array $data): void
    {
        TricefyActivation::updateOrCreate(
            ['installation_id' => $installation->getKey()],
            [...$data, 'user_id' => Auth::id()],
        );

        Notification::make()->title('Aktivasi Tricefy tersimpan.')->success()->send();
    }

    /** Dasar aksi aktivasi; $resolve mengambil Installation dari record. */
    protected static function baseActivate(string $name): Action
    {
        return Action::make($name)
            ->icon(Heroicon::OutlinedBolt)
            ->modalHeading('Aktivasi akun Tricefy')
            ->modalWidth('xl')
            ->modalSubmitActionLabel('Simpan aktivasi');
    }

    // ================= Tabel Instalasi (record = InvoiceItem) =================

    public static function activateForItem(): Action
    {
        return static::baseActivate('activate')
            ->label(fn (InvoiceItem $record) => $record->installation?->activation ? 'Ubah aktivasi' : 'Aktivasi')
            ->color(fn (InvoiceItem $record) => $record->installation?->activation ? 'gray' : 'warning')
            ->visible(fn (InvoiceItem $record) => $record->product === Product::Tricefy && $record->installation !== null)
            ->modalDescription(fn (InvoiceItem $record) => $record->installation?->account_email . ' · ' . $record->summary)
            ->fillForm(fn (InvoiceItem $record) => static::fill($record->installation))
            ->schema(fn (InvoiceItem $record) => static::form($record->installation))
            ->action(fn (InvoiceItem $record, array $data) => static::store($record->installation, $data));
    }

    public static function credentialsForItem(): Action
    {
        return static::baseCredentials('credentials')
            ->visible(fn (InvoiceItem $record) => $record->product === Product::Tricefy && $record->installation !== null)
            ->modalContent(fn (InvoiceItem $record) => view('filament.tricefy-credentials', ['installation' => $record->installation]));
    }

    // ================= Menu Akun Tricefy (record = Installation) =================

    public static function activateForInstallation(): Action
    {
        return static::baseActivate('activate')
            ->label(fn (Installation $record) => $record->activation ? 'Ubah aktivasi' : 'Aktivasi')
            ->color(fn (Installation $record) => $record->activation ? 'gray' : 'warning')
            ->modalDescription(fn (Installation $record) => $record->account_email . ' · ' . $record->invoiceItem?->summary)
            ->fillForm(fn (Installation $record) => static::fill($record))
            ->schema(fn (Installation $record) => static::form($record))
            ->action(fn (Installation $record, array $data) => static::store($record, $data));
    }

    public static function credentialsForInstallation(): Action
    {
        return static::baseCredentials('credentials')
            ->modalContent(fn (Installation $record) => view('filament.tricefy-credentials', ['installation' => $record]));
    }

    protected static function baseCredentials(string $name): Action
    {
        return Action::make($name)
            ->label('Kredensial')
            ->icon(Heroicon::OutlinedLockClosed)
            ->color('gray')
            ->modalHeading('Kredensial akun Tricefy')
            ->modalDescription('Jangan bagikan layar saat pop-up ini terbuka.')
            ->modalWidth('lg')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }
}