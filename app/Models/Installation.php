<?php

namespace App\Models;

// File: app/Models/Installation.php  (GANTI SELURUH ISI — versi R-03)
// Data instalasi 1 item invoice di 1 ruangan — atau instalasi lama (is_legacy) tanpa PO/invoice.
// PENTING: password disimpan terenkripsi memakai APP_KEY di .env.
//          Jika APP_KEY berubah, password lama TIDAK BISA dibaca lagi.

use App\Enums\PcOwnership;
use App\Enums\Product;
use App\Models\Concerns\CascadesSoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Installation extends Model
{
    use CascadesSoftDeletes;
    use SoftDeletes;

    protected $fillable = [
        'invoice_item_id', 'product', 'is_legacy', 'legacy_reference', 'contract_years',
        'room_id', 'usg_unit_id', 'workstation_id', 'delivered_workstation_id', 'swap_reason', 'swap_reason_note', 'installed_at',
        'app_version', 'site_id',
        'account_email', 'email_password', 'tricefy_password', 'account_id',
        'notes',
    ];

    /** Password tidak ikut muncul saat data diubah ke array/JSON (mis. export, log). */
    protected $hidden = [
        'email_password',
        'tricefy_password',
    ];

    protected function casts(): array
    {
        return [
            'swap_reason' => \App\Enums\SwapReason::class,
            'installed_at' => 'date',
            'product' => Product::class,
            'is_legacy' => 'boolean',
            'email_password' => 'encrypted',
            'tricefy_password' => 'encrypted',
        ];
    }

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(InvoiceItem::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    public function usgUnit(): BelongsTo
    {
        return $this->belongsTo(UsgUnit::class)->withTrashed();
    }

    /** PC tempat produk diinstal. */
    public function workstation(): BelongsTo
    {
        return $this->belongsTo(Workstation::class)->withTrashed();
    }

    /** PC SWIT yang diserahkan ke RS pada instalasi ini (bisa berbeda dari tempat instal). */
    public function deliveredWorkstation(): BelongsTo
    {
        return $this->belongsTo(Workstation::class, 'delivered_workstation_id')->withTrashed();
    }

    /** Semua lisensi ViewPoint (riwayat), terbaru dulu. */
    public function licenses(): HasMany
    {
        return $this->hasMany(VpLicense::class)->latest('issued_at')->latest('id');
    }

    /** Lisensi yang sedang dipakai. */
    public function activeLicense(): HasOne
    {
        return $this->hasOne(VpLicense::class)->where('is_active', true);  // selalu hanya 1 yang aktif
    }

    /** Aktivasi akun Tricefy (1:1). */
    public function activation(): HasOne
    {
        return $this->hasOne(TricefyActivation::class);
    }

    /**
     * Status akun Tricefy:
     *  belum    = sudah diinstal, belum diaktivasi
     *  aktif    = masa kontrak berjalan
     *  segera   = berakhir dalam <= 60 hari
     *  berakhir = masa kontrak sudah lewat
     */
    public function getTricefyStatusAttribute(): ?string
    {
        if ($this->isViewpoint()) {
            return null;
        }

        $activation = $this->activation;

        return match (true) {
            ! $activation => 'belum',
            $activation->days_left < 0 => 'berakhir',
            $activation->days_left <= TricefyActivation::WARNING_DAYS => 'segera',
            default => 'aktif',
        };
    }

    public static function tricefyStatusLabel(?string $status): ?string
    {
        return match ($status) {
            'belum' => 'Belum Aktivasi',
            'aktif' => 'Aktif',
            'segera' => 'Segera Berakhir',
            'berakhir' => 'Berakhir',
            default => null,
        };
    }

    public static function tricefyStatusColor(?string $status): string
    {
        return match ($status) {
            'aktif' => 'success',
            'segera' => 'warning',
            'berakhir' => 'danger',
            default => 'gray',
        };
    }

    /** Label produk untuk tabel ruangan, contoh: "ViewPoint 6". */
    public function getProductLabelAttribute(): ?string
    {
        return $this->product?->getLabel();
    }

    public function isViewpoint(): bool
    {
        return $this->product === Product::Viewpoint;
    }

    /** Masa kontrak Tricefy: dari item invoice, atau isian manual untuk data lama. */
    public function getContractYearsValueAttribute(): ?int
    {
        return $this->invoiceItem?->contract_years ?? $this->contract_years;
    }

    /** Sumber data: "INV-001" atau "Data lama (PO-xyz)". */
    public function getSourceLabelAttribute(): string
    {
        if ($this->is_legacy) {
            return 'Instalasi Lama' . ($this->legacy_reference ? " ({$this->legacy_reference})" : '');
        }

        return $this->invoiceItem?->invoice?->invoice_number ?? '-';
    }

    /** Ringkasan produk: dari item invoice, atau keterangan data lama. */
    public function getSummaryAttribute(): ?string
    {
        return $this->invoiceItem?->summary
            ?? ($this->is_legacy && $this->contract_years ? "Kontrak {$this->contract_years} Tahun" : null);
    }

    /** Hanya instalasi di ruangan/customer yang masih aktif (tidak di tempat sampah). */
    public function scopeActiveSite($query)
    {
        return $query->whereIn('room_id', Room::query()->select('id'));
    }

    public function scopeForProduct($query, Product $product)
    {
        return $query->where('product', $product->value);
    }

    /** Ikut terhapus / dipulihkan bersama data ini. */
    public function cascadeDeletes(): array
    {
        return [];
    }

    protected static function booted(): void
    {
        static::saving(function (Installation $installation) {
            if (! $installation->product && $installation->invoice_item_id) {
                $installation->product = InvoiceItem::find($installation->invoice_item_id)?->product;
            }

            $installation->site_id = $installation->site_id ? strtoupper(trim($installation->site_id)) : null;
            $installation->account_email = $installation->account_email ? strtolower(trim($installation->account_email)) : null;
        });

        // Instalasi dihapus (mis. invoice dihapus) → PC yang terpasang karena instalasi ini dilepas lagi
        static::deleted(function (Installation $installation) {
            if (! $installation->isForceDeleting() && ! $installation->is_legacy) {
                $installation->releaseWorkstations();
            }
        });

        // Instalasi dipulihkan → PC dipasang lagi
        static::restored(function (Installation $installation) {
            if (! $installation->is_legacy) {
                $installation->reattachWorkstations();
            }
        });
    }

    /** PC masih dipakai instalasi lain yang aktif? */
    protected function workstationUsedElsewhere(int $pcId): bool
    {
        return static::query()
            ->whereKeyNot($this->getKey())
            ->where(fn ($query) => $query->where('workstation_id', $pcId)->orWhere('delivered_workstation_id', $pcId))
            ->exists();
    }

    public function releaseWorkstations(): void
    {
        // PC yang dipakai / diserahkan lewat instalasi ini. Bila sudah tidak dipakai instalasi aktif lain → ikut terhapus (bisa dipulihkan).
        // Termasuk PC SWIT yang diserahkan lewat instalasi lain di invoice yang sama (mis. ViewPoint & Tricefy di 1 PC).
        $ids = collect([$this->delivered_workstation_id, $this->workstation_id])->filter()->unique();

        Workstation::query()->whereKey($ids)->get()->each(function (Workstation $pc) {
            if ($this->workstationUsedElsewhere($pc->getKey())) {
                return;
            }

            $releasable = match ($pc->ownership) {
                PcOwnership::MilikRs => (int) $pc->getKey() === (int) $this->workstation_id,
                // PC SWIT hanya dihapus bila diserahkan lewat instalasi ini, atau lewat instalasi lain yang juga sudah dihapus
                PcOwnership::Diserahkan => (int) $pc->getKey() === (int) $this->delivered_workstation_id
                    || static::onlyTrashed()->where('delivered_workstation_id', $pc->getKey())->exists(),
                default => false,
            };

            if ($releasable) {
                $pc->delete();
            }
        });
    }

    public function reattachWorkstations(): void
    {
        $ids = collect([$this->delivered_workstation_id, $this->workstation_id])->filter()->unique();

        Workstation::onlyTrashed()->whereKey($ids)->get()->each(function (Workstation $pc) {
            if (in_array($pc->ownership, [PcOwnership::Diserahkan, PcOwnership::MilikRs], true)) {
                $pc->restore();
            }
        });
    }
}
