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
        'room_id', 'usg_unit_id', 'workstation_id', 'delivered_workstation_id', 'installed_at',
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
            return 'Data lama' . ($this->legacy_reference ? " ({$this->legacy_reference})" : '');
        }

        return $this->invoiceItem?->invoice?->invoice_number ?? '-';
    }

    /** Ringkasan produk: dari item invoice, atau keterangan data lama. */
    public function getSummaryAttribute(): ?string
    {
        return $this->invoiceItem?->summary
            ?? ($this->is_legacy ? trim('Data lama ' . ($this->contract_years ? "· kontrak {$this->contract_years} th" : '')) : null);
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
            if (! $installation->isForceDeleting()) {
                $installation->releaseWorkstations();
            }
        });

        // Instalasi dipulihkan → PC dipasang lagi
        static::restored(function (Installation $installation) {
            $installation->reattachWorkstations();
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
        $label = 'Instalasi dibatalkan' . ($this->invoiceItem?->invoice?->invoice_number ? ' (invoice ' . $this->invoiceItem->invoice->invoice_number . ')' : '');

        // PC stok SWIT yang diserahkan lewat instalasi ini → kembali ke stok gudang
        $delivered = Workstation::find($this->delivered_workstation_id);
        if ($delivered && $delivered->ownership === PcOwnership::Diserahkan && ! $this->workstationUsedElsewhere($delivered->getKey())) {
            if ($delivered->room_id) {
                $delivered->moveTo(null, now()->toDateString(), $label);
            }
            $delivered->forceFill([
                'ownership' => PcOwnership::StokSwit->value,
                'handed_over_at' => null,
                'handed_over_invoice_id' => null,
            ])->save();
        }

        // PC milik RS yang didata saat instalasi ini & tidak dipakai instalasi lain → ikut dihapus (bisa dipulihkan)
        $rsPc = Workstation::find($this->workstation_id);
        if ($rsPc && $rsPc->ownership === PcOwnership::MilikRs && ! $this->workstationUsedElsewhere($rsPc->getKey())) {
            $rsPc->delete();
        }
    }

    public function reattachWorkstations(): void
    {
        $rsPc = Workstation::onlyTrashed()->find($this->workstation_id);
        if ($rsPc && $rsPc->ownership === PcOwnership::MilikRs) {
            $rsPc->restore();
        }

        $delivered = Workstation::find($this->delivered_workstation_id);
        if ($delivered && $delivered->ownership === PcOwnership::StokSwit) {
            if ($this->room_id && (int) $delivered->room_id !== (int) $this->room_id) {
                $delivered->moveTo($this->room_id, now()->toDateString(), 'Instalasi dipulihkan');
            }
            $invoice = $this->invoiceItem?->invoice;
            $delivered->forceFill([
                'ownership' => PcOwnership::Diserahkan->value,
                'handed_over_at' => $this->installed_at,
                'handed_over_invoice_id' => $invoice?->getKey(),
            ])->save();
        }
    }
}
