<?php

namespace App\Models;

// File: app/Models/UsgUnit.php  (FILE BARU)
// Unit mesin USG nyata (per SN).

use App\Enums\EquipmentStatus;
use App\Models\Concerns\HasMovements;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class UsgUnit extends Model
{
    use SoftDeletes, HasMovements;

    protected $fillable = [
        'usg_model_id', 'serial_number', 'room_id', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => EquipmentStatus::class,
        ];
    }

    /** Instalasi aktif yang memakai USG ini (ViewPoint / Tricefy). */
    public function installations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Installation::class);
    }

    public function usgModel(): BelongsTo
    {
        return $this->belongsTo(UsgModel::class)->withTrashed();
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    /** Label untuk dropdown instalasi nanti, contoh: "SN0001 · GE Voluson E10". */
    public function getLabelAttribute(): string
    {
        return $this->serial_number . ' · ' . ($this->usgModel?->full_name ?? '?');
    }

    protected static function booted(): void
    {
        static::saving(function (UsgUnit $u) {
            $u->serial_number = strtoupper(trim($u->serial_number));
        });
    }
}