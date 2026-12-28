<?php

namespace App\Models;

// File: app/Models/InvoiceItem.php  (GANTI SELURUH ISI — versi T-09)
// 1 baris = 1 produk (1 lisensi ViewPoint atau 1 akun Tricefy).
// Di T-09 setiap item akan punya data instalasi (ruangan, USG, PC, dll).

use App\Enums\Product;
use App\Enums\TricefyPlan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id', 'purchase_order_item_id', 'product',
        'vp_package', 'ge_order_number',
        'tricefy_plan', 'study_quota', 'scanner_quota', 'contract_years',
        'notes', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'product' => Product::class,
            'tricefy_plan' => TricefyPlan::class,
            'study_quota' => 'integer',
            'scanner_quota' => 'integer',
            'contract_years' => 'integer',
        ];
    }

    /** Item PO yang ditagih oleh baris invoice ini (R-04). */
    public function purchaseOrderItem(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class)->withTrashed();
    }

    public function installation(): HasOne
    {
        return $this->hasOne(Installation::class);
    }

    /**
     * Ringkasan paket, contoh:
     *  ViewPoint: "Obgyn · Order GE-001"
     *  Tricefy  : "Per studies 5.000 · 3 tahun"
     */
    public function getSummaryAttribute(): string
    {
        if ($this->product === Product::Viewpoint) {
            return collect([
                $this->vp_package,
                $this->ge_order_number ? "Order {$this->ge_order_number}" : null,
            ])->filter()->implode(' · ');
        }

        $plan = $this->tricefy_plan?->getLabel();

        if ($this->tricefy_plan === TricefyPlan::PerStudies && $this->study_quota) {
            $plan .= ' ' . number_format($this->study_quota, 0, ',', '.');
        }
        if ($this->tricefy_plan === TricefyPlan::PerScanner && $this->scanner_quota) {
            $plan .= ' ' . $this->scanner_quota . ' scanner';
        }

        return collect([
            $plan,
            $this->contract_years ? "{$this->contract_years} tahun" : null,
        ])->filter()->implode(' · ');
    }
}