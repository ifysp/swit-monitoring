<?php

namespace App\Models\Concerns;

// File: app/Models/Concerns/HasMovements.php  (FILE BARU — buat folder app/Models/Concerns)
// Dipakai oleh UsgUnit & Workstation: riwayat penempatan + fungsi pindah ruangan.

use App\Models\EquipmentMovement;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Petunjuk untuk VS Code (Intelephense): trait ini hanya dipakai di Model Eloquent.
 *
 * @mixin Model
 * @property int|null $room_id
 */
trait HasMovements
{
    public static function bootHasMovements(): void
    {
        // Saat alat dibuat langsung dengan ruangan -> catat "Penempatan awal"
        static::created(function ($model) {
            if ($model->room_id) {
                $model->movements()->create([
                    'from_room_id' => null,
                    'to_room_id' => $model->room_id,
                    'moved_at' => now()->toDateString(),
                    'reason' => 'Penempatan awal',
                    'user_id' => Auth::id(),
                ]);
            }
        });
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(EquipmentMovement::class, 'movable')
            ->orderByDesc('moved_at')
            ->orderByDesc('id');
    }

    /**
     * Pindahkan alat ke ruangan lain (null = tarik ke gudang) dan catat riwayatnya.
     */
    public function moveTo(?int $toRoomId, string $movedAt, ?string $reason = null): void
    {
        DB::transaction(function () use ($toRoomId, $movedAt, $reason) {
            $this->movements()->create([
                'from_room_id' => $this->room_id,
                'to_room_id' => $toRoomId,
                'moved_at' => $movedAt,
                'reason' => $reason,
                'user_id' => Auth::id(),
            ]);

            $this->room_id = $toRoomId;
            $this->save();
        });
    }
}