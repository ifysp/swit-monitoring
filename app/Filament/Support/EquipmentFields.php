<?php

namespace App\Filament\Support;

// Komponen bersama untuk Alat USG & PC: pemilih ruangan, aksi Pindah ruangan, aksi Riwayat.

use App\Models\Customer;
use App\Models\Room;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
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
                ->placeholder('Gudang (Belum Ditempatkan)')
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
                ->placeholder(fn ($get) => $get('customer_id') ? 'Pilih Ruangan' : 'Pilih Customer Dulu')
                ->options(fn ($get) => $get('customer_id')
                    ? Room::query()->where('customer_id', $get('customer_id'))->orderBy('name')->pluck('name', 'id')->all()
                    : [])
                ->searchable()
                ->disabled(fn ($get) => blank($get('customer_id')))
                ->required(fn ($get) => filled($get('customer_id')))
                ->helperText(fn ($get) => $get('customer_id') && Room::where('customer_id', $get('customer_id'))->doesntExist()
                    ? 'Customer Ini Belum Punya Ruangan. Tambahkan Di Menu Customer / Site.'
                    : null),
        ];
    }

    /** Aksi "Pindah ruangan" — mencatat riwayat lalu mengubah lokasi alat. */
    public static function moveAction(): Action
    {
        return Action::make('move')
            ->label('Pindah Ruangan')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('warning')
            ->modalHeading('Pindah Ruangan')
            ->modalIcon(Heroicon::OutlinedArrowsRightLeft)
            ->modalWidth('xl')
            ->modalSubmitActionLabel('Pindahkan')
            ->schema([
                TextEntry::make('current_location')
                    ->label('Lokasi Sekarang')
                    ->state(fn (Model $record) => $record->room
                        ? $record->room->name . ' · ' . ($record->room->customer?->name ?? '-')
                        : 'Gudang (Belum Ditempatkan)')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->weight('semibold')
                    ->columnSpanFull(),

                Grid::make(['default' => 1, 'sm' => 2])
                    ->schema(self::roomPicker())
                    ->columnSpanFull(),

                Grid::make(['default' => 1, 'sm' => 2])
                    ->schema([
                        DatePicker::make('moved_at')
                            ->label('Tanggal Pindah')
                            ->default(now())
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->maxDate(now())
                            ->required(),
                    ])
                    ->columnSpanFull(),

                Textarea::make('reason')
                    ->label('Alasan Pindah')
                    ->rows(2)
                    ->required()
                    ->columnSpanFull(),
            ])
            ->action(function (Model $record, array $data): void {
                $to = $data['room_id'] ?? null;

                if ((int) $to === (int) $record->room_id) {
                    Notification::make()->title('Ruangan Tujuan Sama Dengan Lokasi Sekarang')->warning()->send();
                    return;
                }

                $record->moveTo($to ? (int) $to : null, $data['moved_at'], $data['reason']);

                Notification::make()->title('Berhasil Dipindahkan')->success()->send();
            });
    }

    /** Aksi "Riwayat" — menampilkan semua perpindahan alat. */
    public static function historyAction(): Action
    {
        return Action::make('history')
            ->label('Riwayat')
            ->icon(Heroicon::OutlinedClock)
            ->color('gray')
            ->modalHeading('Riwayat Penempatan')
            ->modalWidth('3xl')
            ->modalContent(fn (Model $record) => view('filament.movement-history', [
                'movements' => $record->movements()->with(['fromRoom.customer', 'toRoom.customer', 'user'])->get(),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }
}