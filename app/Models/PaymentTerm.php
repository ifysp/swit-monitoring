<?php

namespace App\Models;

// File: app/Models/PaymentTerm.php  (FILE BARU)

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PaymentTerm extends Model
{
    /** Termin dianggap "segera jatuh tempo" bila <= sekian hari lagi. */
    public const SOON_DAYS = 7;

    protected $fillable = [
        'invoice_id', 'term_number', 'due_date', 'amount', 'paid_at', 'proof_file', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'paid_at' => 'date',
            'amount' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereNull('paid_at');
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNull('paid_at')->whereDate('due_date', '<', now()->toDateString());
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    /** lunas | terlambat | segera | belum */
    public function getStatusAttribute(): string
    {
        if ($this->isPaid()) {
            return 'lunas';
        }

        $days = (int) now()->startOfDay()->diffInDays($this->due_date, false);

        return match (true) {
            $days < 0 => 'terlambat',
            $days <= self::SOON_DAYS => 'segera',
            default => 'belum',
        };
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            'lunas' => 'Lunas',
            'terlambat' => 'Terlambat',
            'segera' => 'Segera jatuh tempo',
            default => 'Belum dibayar',
        };
    }

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            'lunas' => 'success',
            'terlambat' => 'danger',
            'segera' => 'warning',
            default => 'gray',
        };
    }

    /** Keterangan hari, contoh: "lewat 3 hari" / "5 hari lagi" / "hari ini". */
    public function getDueInfoAttribute(): ?string
    {
        if ($this->isPaid()) {
            return 'dibayar ' . $this->paid_at?->format('d/m/Y');
        }

        $days = (int) now()->startOfDay()->diffInDays($this->due_date, false);

        return match (true) {
            $days < 0 => 'lewat ' . abs($days) . ' hari',
            $days === 0 => 'jatuh tempo hari ini',
            default => $days . ' hari lagi',
        };
    }

    public function getProofUrlAttribute(): ?string
    {
        return $this->proof_file ? Storage::disk('public')->url($this->proof_file) : null;
    }
}