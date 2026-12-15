<?php

namespace App\Models;

// File: app/Models/Room.php  (GANTI SELURUH ISI — versi T-09)
// Ruangan di dalam customer. Berisi unit USG & PC, nanti (T-09) lokasi instalasi.

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_id', 'name', 'location', 'pic_name', 'pic_phone', 'notes',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function usgUnits(): HasMany
    {
        return $this->hasMany(UsgUnit::class);
    }

    public function workstations(): HasMany
    {
        return $this->hasMany(Workstation::class);
    }

    public function installations(): HasMany
    {
        return $this->hasMany(Installation::class);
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