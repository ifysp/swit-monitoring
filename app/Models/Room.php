<?php

namespace App\Models;

// File: app/Models/Room.php  (FILE BARU)
// Ruangan di dalam customer. Nanti (T-06) berisi unit USG & PC,
// dan (T-09) menjadi lokasi instalasi ViewPoint/Tricefy.

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_id', 'name', 'location', 'pic_name', 'pic_phone', 'notes',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** Label lengkap untuk dropdown, contoh: "RSUD Pasar Rebo — Poli Obgyn". */
    public function getFullNameAttribute(): string
    {
        return ($this->customer?->name ?? '?') . ' — ' . $this->name;
    }

    protected static function booted(): void
    {
        static::saving(function (Room $r) {
            $r->name = trim(preg_replace('/\s+/', ' ', $r->name));
        });
    }
}