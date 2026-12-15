<?php

namespace App\Models;

// File: app/Models/Invoice.php  (FILE BARU)

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'purchase_order_id', 'invoice_number', 'invoice_date', 'final_price',
        'payment_method', 'file_path', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'final_price' => 'integer',
            'payment_method' => PaymentMethod::class,
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort');
    }

    /** Customer diambil lewat PO. */
    public function getCustomerAttribute(): ?Customer
    {
        return $this->purchaseOrder?->customer;
    }

    protected static function booted(): void
    {
        static::saving(function (Invoice $invoice) {
            $invoice->invoice_number = strtoupper(trim($invoice->invoice_number));
        });
    }
}