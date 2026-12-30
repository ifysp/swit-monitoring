<?php

namespace App\Filament\Support;

// File: app/Filament/Support/DocumentActions.php  (GANTI SELURUH ISI — versi T-13)
// Aksi Berita Acara & Tukar Faktur di halaman detail invoice (record = Invoice).
// ATURAN: closure Filament memakai nama parameter bawaan ($query, $record, $state, $get, $set, $data).

use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class DocumentActions
{
    protected static function fileField(string $name, string $label, string $directory, bool $required = true): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->disk('public')
            ->directory($directory)
            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
            ->maxSize(10240)
            ->downloadable()
            ->openable()
            ->required($required);
    }

    // ================= BERITA ACARA =================

    public static function beritaAcara(): Action
    {
        return Action::make('beritaAcara')
            ->label(fn (Invoice $record) => $record->isBaDone() ? 'Ubah' : 'Isi Berita Acara')
            ->icon(Heroicon::OutlinedDocumentCheck)
            ->color(fn (Invoice $record) => $record->isBaDone() ? 'gray' : 'primary')
            ->disabled(fn (Invoice $record) => $record->baBlockedReason() !== null || $record->isFakturDone())
            ->tooltip(fn (Invoice $record) => $record->isFakturDone()
                ? 'Terkunci: Tukar Faktur Sudah Dilakukan'
                : $record->baBlockedReason())
            ->modalHeading('Berita Acara')
            ->modalSubmitActionLabel('Simpan')
            ->modalWidth('xl')
            ->fillForm(fn (Invoice $record) => [
                'ba_date' => $record->ba_date?->toDateString() ?? now()->toDateString(),
                'ba_file' => $record->ba_file,
            ])
            ->schema(fn (Invoice $record) => [
                DatePicker::make('ba_date')
                    ->label('Tanggal BA')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->minDate($record->installations()->max('installed_at'))
                    ->maxDate(now())
                    ->required(),
                static::fileField('ba_file', 'File BA (PDF / Gambar)', 'berita-acara'),
            ])
            ->action(function (Invoice $record, array $data): void {
                $record->update($data);
                Notification::make()->title('Berita Acara Tersimpan')->success()->send();
            });
    }

    public static function cancelBeritaAcara(): Action
    {
        return Action::make('cancelBeritaAcara')
            ->label('Batalkan Berita Acara')
            ->icon(Heroicon::OutlinedXMark)
            ->color('danger')
            ->visible(fn (Invoice $record) => $record->isBaDone() && ! $record->isFakturDone())
            ->requiresConfirmation()
            ->modalDescription('Tanggal & File BA Akan Dihapus.')
            ->action(function (Invoice $record): void {
                $record->update(['ba_date' => null, 'ba_file' => null]);
                Notification::make()->title('Berita Acara Dibatalkan')->success()->send();
            });
    }

    // ================= TUKAR FAKTUR =================

    public static function tukarFaktur(): Action
    {
        return Action::make('tukarFaktur')
            ->label(fn (Invoice $record) => $record->isFakturDone() ? 'Ubah' : 'Isi Tukar Faktur')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color(fn (Invoice $record) => $record->isFakturDone() ? 'gray' : 'primary')
            ->disabled(fn (Invoice $record) => $record->fakturBlockedReason() !== null)
            ->tooltip(fn (Invoice $record) => $record->fakturBlockedReason())
            ->modalHeading('Tukar Faktur')
            ->modalSubmitActionLabel('Simpan')
            ->modalWidth('xl')
            ->fillForm(fn (Invoice $record) => [
                'faktur_date' => $record->faktur_date?->toDateString() ?? now()->toDateString(),
                'faktur_receipt_file' => $record->faktur_receipt_file,
                'tax_invoice_number' => $record->tax_invoice_number,
                'tax_invoice_file' => $record->tax_invoice_file,
            ])
            ->schema(fn (Invoice $record) => [
                DatePicker::make('faktur_date')
                    ->label('Tanggal Tukar Faktur')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->minDate($record->ba_date)
                    ->maxDate(now())
                    ->required(),
                static::fileField('faktur_receipt_file', 'Tanda Terima (PDF / Gambar)', 'tukar-faktur'),
                TextInput::make('tax_invoice_number')
                    ->label('No. Faktur Pajak')
                    ->maxLength(100),
                static::fileField('tax_invoice_file', 'File Faktur Pajak', 'faktur-pajak', required: false),
            ])
            ->action(function (Invoice $record, array $data): void {
                $record->update($data);
                Notification::make()->title('Tukar Faktur Tersimpan')->success()->send();
            });
    }

    public static function cancelTukarFaktur(): Action
    {
        return Action::make('cancelTukarFaktur')
            ->label('Batalkan Tukar Faktur')
            ->icon(Heroicon::OutlinedXMark)
            ->color('danger')
            // tidak bisa dibatalkan bila sudah ada pembayaran tercatat
            ->visible(fn (Invoice $record) => $record->isFakturDone() && ! $record->hasPayments())
            ->requiresConfirmation()
            ->modalDescription('Data Tukar Faktur Akan Dihapus.')
            ->action(function (Invoice $record): void {
                $record->update([
                    'faktur_date' => null,
                    'faktur_receipt_file' => null,
                    'tax_invoice_number' => null,
                    'tax_invoice_file' => null,
                ]);
                Notification::make()->title('Tukar Faktur Dibatalkan')->success()->send();
            });
    }
}