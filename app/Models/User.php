<?php

namespace App\Models;

// File: app/Models/User.php  (GANTI SELURUH ISI FILE)

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Hanya email yang terdaftar di ADMIN_EMAILS (.env) yang boleh masuk panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return in_array(
            strtolower($this->email),
            array_map('strtolower', config('swit.admin_emails', [])),
            true
        );
    }

    /**
     * Inisial nama untuk avatar (contoh: "Kak Sara" -> "KS").
     */
    public function getInitialsAttribute(): string
    {
        return collect(explode(' ', $this->name))
            ->filter()
            ->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('');
    }
}
