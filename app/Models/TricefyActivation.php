<?php

namespace App\Models;

// File: app/Models/TricefyActivation.php  (FILE BARU)

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TricefyActivation extends Model
{
    /** Berapa hari sebelum berakhir dianggap "segera berakhir". */
    public const WARNING_DAYS = 60;

    protected $fillable = [
        'installation_id', 'activated_at', 'expires_at', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'activated_at' => 'date',
            'expires_at' => 'date',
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

    /** Sisa hari sampai berakhir (negatif = sudah lewat). */
    public function getDaysLeftAttribute(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->expires_at, false);
    }
}