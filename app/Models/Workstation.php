<?php

namespace App\Models;

// File: app/Models/Workstation.php  (FILE BARU)
// Unit PC nyata. Spesifikasi & asal (Paket ViewPoint / Milik RS) diambil dari PcSpec.

use App\Enums\EquipmentStatus;
use App\Models\Concerns\HasMovements;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Workstation extends Model
{
    use SoftDeletes, HasMovements;

    protected $fillable = [
        'pc_spec_id', 'hostname', 'serial_number', 'ip_address', 'remote_id', 'room_id', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => EquipmentStatus::class,
        ];
    }

    public function pcSpec(): BelongsTo
    {
        return $this->belongsTo(PcSpec::class)->withTrashed();
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    /** Label untuk dropdown, contoh: "USER01 · Server + Client". */
    public function getLabelAttribute(): string
    {
        return collect([$this->hostname, $this->pcSpec?->role?->getLabel()])->filter()->implode(' · ');
    }

    protected static function booted(): void
    {
        static::saving(function (Workstation $w) {
            $w->hostname = strtoupper(trim($w->hostname));
            $w->serial_number = $w->serial_number ? strtoupper(trim($w->serial_number)) : null;
        });
    }
}