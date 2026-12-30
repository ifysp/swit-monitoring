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

    /** Nama pembayaran untuk tampilan: "Cash" atau "Cicilan 2". */
    public function getLabelAttribute(): string
    {
        return $this->invoice?->payment_method === \App\Enums\PaymentMethod::Cash ? 'Cash' : "Cicilan {$this->term_number}";
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            'lunas' => 'Lunas',
            'terlambat' => 'Terlambat',
            'segera' => 'Segera Jatuh Tempo',
            default => 'Belum Dibayar',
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
            return 'Dibayar ' . $this->paid_at?->format('d/m/Y');
        }

        $days = (int) now()->startOfDay()->diffInDays($this->due_date, false);

        return match (true) {
            $days < 0 => 'Lewat ' . abs($days) . ' Hari',
            $days === 0 => 'Jatuh Tempo Hari Ini',
            default => $days . ' Hari Lagi',
        };
    }

    public function getProofUrlAttribute(): ?string
    {
        return $this->proof_file ? Storage::disk('public')->url($this->proof_file) : null;
    }
}