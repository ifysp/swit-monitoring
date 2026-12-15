<?php

namespace App\Models;

// File: app/Models/Installation.php  (FILE BARU)
// Data instalasi 1 item invoice di 1 ruangan.
// PENTING: password disimpan terenkripsi memakai APP_KEY di .env.
//          Jika APP_KEY berubah, password lama TIDAK BISA dibaca lagi.

use App\Enums\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Installation extends Model
{
    protected $fillable = [
        'invoice_item_id', 'room_id', 'usg_unit_id', 'workstation_id', 'installed_at',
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

    public function workstation(): BelongsTo
    {
        return $this->belongsTo(Workstation::class)->withTrashed();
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