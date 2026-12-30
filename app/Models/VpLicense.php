<?php

namespace App\Models;

// File: app/Models/VpLicense.php  (FILE BARU)

use App\Enums\LicenseType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class VpLicense extends Model
{
    protected $fillable = [
        'installation_id', 'type', 'source_site_id', 'file_path', 'original_name',
        'issued_at', 'valid_until', 'is_active', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => LicenseType::class,
            'issued_at' => 'date',
            'valid_until' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function installation(): BelongsTo
    {
        return $this->belongsTo(Installation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getDownloadUrlAttribute(): ?string
    {
        return $this->file_path ? route('vp-license.download', $this) : null;
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }

    /** Berapa hari lisensi sementara sudah dipakai. */
    public function getDaysActiveAttribute(): int
    {
        return (int) $this->issued_at?->diffInDays(now());
    }

    /** Hanya lisensi milik instalasi di customer yang masih aktif. */
    public function scopeActiveSite($query)
    {
        return $query->whereHas('installation', fn ($installation) => $installation->activeSite());
    }
}
