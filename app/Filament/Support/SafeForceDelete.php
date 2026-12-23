<?php

namespace App\Filament\Support;

// File: app/Filament/Support/SafeForceDelete.php  (GANTI SELURUH ISI — versi R-01: + pengecekan tambahan)
// Tombol "Hapus permanen" yang aman: bila data masih dipakai data lain
// (mis. customer masih punya PO), tampilkan pesan yang jelas — bukan layar error.

use Closure;
use Filament\Actions\ForceDeleteAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class SafeForceDelete
{
    /**
     * @param  string|null  $hint  saran tambahan, contoh: "Hapus dulu PO milik customer ini."
     * @param  Closure|null  $blockedWhen  fn (Model $record): ?string — kembalikan alasan bila TIDAK boleh dihapus
     *                                     (untuk relasi yang di database tidak dikunci, mis. nullOnDelete)
     */
    public static function make(?string $hint = null, ?Closure $blockedWhen = null): ForceDeleteAction
    {
        return ForceDeleteAction::make()
            ->using(function (Model $record) use ($hint, $blockedWhen): bool {
                if ($blockedWhen && ($reason = $blockedWhen($record))) {
                    Notification::make()
                        ->title('Tidak bisa dihapus permanen')
                        ->body($reason . ' Biarkan saja di "Data terhapus" bila tidak dipakai lagi.')
                        ->danger()
                        ->persistent()
                        ->send();

                    return false;
                }

                try {
                    return (bool) DB::transaction(fn () => $record->forceDelete());
                } catch (QueryException $e) {
                    // 23000 = data masih direferensikan tabel lain (foreign key)
                    if ($e->getCode() !== '23000') {
                        throw $e;
                    }

                    Notification::make()
                        ->title('Tidak bisa dihapus permanen')
                        ->body('Data ini masih dipakai oleh data lain (PO, invoice, instalasi, atau alat). '
                            . ($hint ? $hint . ' ' : '')
                            . 'Biarkan saja di "Data terhapus" bila tidak dipakai lagi.')
                        ->danger()
                        ->persistent()
                        ->send();

                    return false;
                }
            })
            ->failureNotification(null);
    }
}
