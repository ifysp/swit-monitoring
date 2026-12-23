<?php

namespace App\Models;

// File: app/Models/Installation.php  (GANTI SELURUH ISI — versi R-01)
// Data instalasi 1 item invoice di 1 ruangan.
// PENTING: password disimpan terenkripsi memakai APP_KEY di .env.
//          Jika APP_KEY berubah, password lama TIDAK BISA dibaca lagi.

use App\Enums\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Installation extends Model
{
    protected $fillable = [
        'invoice_item_id', 'room_id', 'usg_unit_id', 'workstation_id', 'delivered_workstation_id', 'installed_at',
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
            'belum' => 'Belum aktivasi',
            'aktif' => 'Aktif',
            'segera' => 'Segera berakhir',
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
        return $this->invoiceItem?->product?->getLabel();
    }

    public function isViewpoint(): bool
    {
        return $this->invoiceItem?->product === Product::Viewpoint;
    }

    protected static function booted(): void
    {
        static::saving(function (Installation $installation) {
            $installation->site_id = $installation->site_id ? strtoupper(trim($installation->site_id)) : null;
            $installation->account_email = $installation->account_email ? strtolower(trim($installation->account_email)) : null;
        });
    }
}