<?php

namespace App\Models;

// File: app/Models/PurchaseOrderItem.php  (FILE BARU)

use App\Enums\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
