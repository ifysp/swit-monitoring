<?php

namespace App\Models;

// File: app/Models/PcSpec.php  (FILE BARU)
// Master spesifikasi PC. Unit PC sebenarnya (per ruangan) dibuat di T-06
// dan memilih salah satu spesifikasi dari sini.

use App\Enums\PcRole;
use App\Enums\PcSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PcSpec extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'source', 'role', 'cpu', 'ram', 'storage', 'vga', 'os', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'source' => PcSource::class,
            'role' => PcRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Ringkasan spek 1 baris, contoh: "i5-10400F · 16 GB · SSD 256 GB". */
    public function getSummaryAttribute(): string
    {
        return collect([$this->cpu, $this->ram, $this->storage, $this->vga, $this->os])
            ->filter()
            ->implode(' · ');
    }
}