<?php

namespace App\Models;

// File: app/Models/UsgModel.php  (FILE BARU)

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UsgModel extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'brand',
        'model',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** Hanya model yang aktif (dipakai di dropdown form instalasi nanti). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Label lengkap, contoh: "GE Voluson E10". */
    public function getFullNameAttribute(): string
    {
        return "{$this->brand} {$this->model}";
    }

    /** Rapikan input: hapus spasi berlebih sebelum disimpan. */
    protected static function booted(): void
    {
        static::saving(function (UsgModel $m) {
            $m->brand = trim(preg_replace('/\s+/', ' ', $m->brand));
            $m->model = trim(preg_replace('/\s+/', ' ', $m->model));
        });
    }
}
