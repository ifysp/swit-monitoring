<?php

namespace App\Models;

// File: app/Models/PurchaseOrderItem.php  (GANTI SELURUH ISI — versi R-04)

use App\Enums\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrderItem extends Model
{
    protected $fillable = [
        'purchase_order_id', 'product', 'quantity', 'description', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'product' => Product::class,
            'quantity' => 'integer',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /** Item invoice yang menagih item PO ini (invoice di tempat sampah tidak dihitung). */
    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)
            ->whereIn('invoice_id', Invoice::query()->select('id')); // tanpa invoice di tempat sampah
    }

    /** Jumlah yang sudah ditagih, tidak termasuk invoice $exceptInvoiceId (dipakai saat mengubah invoice). */
    public function billedCount(?int $exceptInvoiceId = null): int
    {
        return $this->invoiceItems()
            ->when($exceptInvoiceId, fn ($query) => $query->where('invoice_id', '!=', $exceptInvoiceId))
            ->count();
    }

    public function remaining(?int $exceptInvoiceId = null): int
    {
        return max(0, max(1, (int) $this->quantity) - $this->billedCount($exceptInvoiceId));
    }

    /** "Sudah Ditagih 1 Dari 2" */
    public function getBillingLabelAttribute(): string
    {
        $billed = $this->billedCount();
        $qty = max(1, (int) $this->quantity);

        return $billed >= $qty ? "Sudah Ditagih Semua ({$qty})" : "Sudah Ditagih {$billed} Dari {$qty}";
    }
}
