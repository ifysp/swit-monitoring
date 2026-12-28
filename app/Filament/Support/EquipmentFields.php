<?php

namespace App\Filament\Support;

// File: app/Filament/Support/EquipmentFields.php  (FILE BARU — buat folder app/Filament/Support)
// Komponen bersama untuk Alat USG & PC: pemilih ruangan, aksi Pindah ruangan, aksi Riwayat.

use App\Models\Customer;
use App\Models\Room;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class EquipmentFields
{
    /**
     * Pilih Customer dulu, lalu Ruangan milik customer tsb.
     * Customer kosong = alat belum ditempatkan (gudang).
     */
    /** Customer pemilik PC yang sudah diserahkan / milik RS (tidak boleh pindah ke customer lain). */
    public static function lockedCustomerId(?Model $record): ?int
    {
        if (! $record instanceof \App\Models\Workstation || $record->ownership === \App\Enums\PcOwnership::StokSwit) {
            return null;
        }

        return $record->room?->customer_id;
    }

    public static function roomPicker(): array
    {
        return [
            Select::make('customer_id')
                ->label('Customer')
                ->placeholder('Belum ditempatkan (gudang)')
                ->options(fn (?Model $record) => Customer::query()
                    // PC yang sudah diserahkan / milik RS hanya bisa pindah di customer yang sama
                    ->when(static::lockedCustomerId($record), fn ($query, $customerId) => $query->whereKey($customerId))
                    ->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->live()
                ->afterStateUpdated(fn ($set) => $set('room_id', null))
                ->required(fn (?Model $record) => filled(static::lockedCustomerId($record)))
                ->dehydrated(false),   // tidak disimpan; yang disimpan hanya room_id

            Select::make('room_id')
                ->label('Ruangan')
                ->placeholder(fn ($get) => $get('customer_id') ? 'Pilih ruangan' : 'Pilih customer dulu')
                ->options(fn ($get) => $get('customer_id')
                    ? Room::query()->where('customer_id', $get('customer_id'))->orderBy('name')->pluck('name', 'id')->all()
                    : [])
                ->searchable()
                ->disabled(fn ($get) => blank($get('customer_id')))
                ->required(fn ($get) => filled($get('customer_id')))
                ->helperText(fn ($get) => $get('customer_id') && Room::where('customer_id', $get('customer_id'))->doesntExist()
                    ? 'Customer ini belum punya ruangan. Tambahkan dulu di menu Customer / Site.'
                    : null),
        ];
    }

    /** Aksi "Pindah ruangan" — mencatat riwayat lalu mengubah lokasi alat. */
    public static function moveAction(): Action
    {
        return Action::make('move')
            ->label('Pindah ruangan')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('warning')
            ->modalHeading('Pindah ruangan')
            ->modalDescription(fn (Model $record) => 'Lokasi sekarang: ' . ($record->room?->full_name ?? 'Belum ditempatkan (gudang)'))
            ->modalSubmitActionLabel('Pindahkan')
            ->schema([
                ...self::roomPicker(),
                DatePicker::make('moved_at')
                    ->label('Tanggal pindah')
                    ->default(now())
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->maxDate(now())
                    ->required(),
                Textarea::make('reason')
                    ->label('Alasan / catatan')
                    ->placeholder('contoh: ruangan direnovasi, dipindah ke Radiologi')
                    ->rows(2)
                    ->required(),
            ])
            ->action(function (Model $record, array $data): void {
                $to = $data['room_id'] ?? null;

                if ((int) $to === (int) $record->room_id) {
                    Notification::make()->title('Ruangan tujuan sama dengan lokasi sekarang.')->warning()->send();
                    return;
                }

                $record->moveTo($to ? (int) $to : null, $data['moved_at'], $data['reason']);

                Notification::make()->title('Alat berhasil dipindahkan.')->success()->send();
            });
    }

    /** Aksi "Riwayat" — menampilkan semua perpindahan alat. */
    public static function historyAction(): Action
    {
        return Action::make('history')
            ->label('Riwayat')
            ->icon(Heroicon::OutlinedClock)
            ->color('gray')
            ->modalHeading('Riwayat penempatan')
            ->modalWidth('3xl')
            ->modalContent(fn (Model $record) => view('filament.movement-history', [
                'movements' => $record->movements()->with(['fromRoom.customer', 'toRoom.customer', 'user'])->get(),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }
}