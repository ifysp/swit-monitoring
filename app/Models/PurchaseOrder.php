<?php

namespace App\Models;

// File: app/Models/PurchaseOrder.php  (FILE BARU)
// 1 PO bisa punya banyak invoice (relasi invoices() ditambahkan di T-08).

use App\Models\Concerns\CascadesSoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseOrder extends Model
{
    use SoftDeletes;
    use CascadesSoftDeletes;

    protected $fillable = [
        'customer_id', 'po_number', 'po_date', 'file_path', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'po_date' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class)->orderBy('sort');
    }

        public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Ringkasan produk, contoh: "ViewPoint 6 ×1, Tricefy ×2". */
    public function getProductSummaryAttribute(): string
    {
        return $this->items
            ->map(fn (PurchaseOrderItem $item) => $item->product->getLabel() . ' ×' . $item->quantity)
            ->implode(', ');
    }

    /** Ikut terhapus / dipulihkan bersama data ini. */
    public function cascadeDeletes(): array
    {
        return ['invoices'];
    }

    protected static function booted(): void
    {
        static::saving(function (PurchaseOrder $po) {
            $po->po_number = strtoupper(trim($po->po_number));
        });
    }
}
