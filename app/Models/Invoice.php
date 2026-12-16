<?php

namespace App\Models;

// File: app/Models/Invoice.php  (GANTI SELURUH ISI — versi T-13)

use App\Enums\PaymentMethod;
use App\Enums\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'purchase_order_id', 'invoice_number', 'invoice_date', 'final_price',
        'payment_method', 'file_path', 'notes',
        'ba_date', 'ba_file',
        'faktur_date', 'faktur_receipt_file', 'tax_invoice_number', 'tax_invoice_file',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'final_price' => 'integer',
            'payment_method' => PaymentMethod::class,
            'ba_date' => 'date',
            'faktur_date' => 'date',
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

    public function installations(): HasManyThrough
    {
        return $this->hasManyThrough(Installation::class, InvoiceItem::class);
    }

    /** Sudah ada minimal 1 produk yang diinstal? (dipakai untuk mengunci data invoice) */
    public function hasInstallations(): bool
    {
        return $this->installations()->exists();
    }

    /** Semua produk di invoice ini sudah diinstal? */
    public function isFullyInstalled(): bool
    {
        return $this->items()->exists()
            && $this->items()->whereDoesntHave('installation')->doesntExist();
    }

    public function paymentTerms(): HasMany
    {
        return $this->hasMany(PaymentTerm::class)->orderBy('term_number');
    }

    /** Total yang sudah dibayar. */
    public function getPaidAmountAttribute(): int
    {
        return (int) $this->paymentTerms()->whereNotNull('paid_at')->sum('amount');
    }

    /** Sisa tagihan = harga final - terbayar. */
    public function getOutstandingAmountAttribute(): int
    {
        return max(0, (int) $this->final_price - $this->paid_amount);
    }

    /** Total nominal semua termin yang dijadwalkan. */
    public function getScheduledAmountAttribute(): int
    {
        return (int) $this->paymentTerms()->sum('amount');
    }

    public function hasPayments(): bool
    {
        return $this->paymentTerms()->whereNotNull('paid_at')->exists();
    }

    /** Jadwal termin sudah dibuat & totalnya = harga final? */
    public function isScheduleValid(): bool
    {
        return $this->paymentTerms()->exists() && $this->scheduled_amount === (int) $this->final_price;
    }

    /** CLEAR = jadwal valid & semua termin lunas. */
    public function isCleared(): bool
    {
        return $this->isScheduleValid()
            && $this->paymentTerms()->whereNull('paid_at')->doesntExist();
    }

    /** null = boleh mencatat pembayaran; string = alasan belum boleh. */
    public function paymentBlockedReason(): ?string
    {
        return $this->isFakturDone() ? null : 'Tukar faktur belum dilakukan.';
    }

    /** Semua item Tricefy sudah diaktivasi? (true bila invoice tidak punya Tricefy) */
    public function isFullyActivated(): bool
    {
        return $this->items()
            ->where('product', Product::Tricefy->value)
            ->where(fn ($w) => $w->whereDoesntHave('installation')
                ->orWhereDoesntHave('installation.activation'))
            ->doesntExist();
    }

    public function isBaDone(): bool
    {
        return $this->ba_date !== null;
    }

    public function isFakturDone(): bool
    {
        return $this->faktur_date !== null;
    }

    /** null = boleh isi Berita Acara; string = alasan belum boleh. */
    public function baBlockedReason(): ?string
    {
        return $this->isFullyInstalled() ? null : 'Semua produk harus sudah diinstal dulu.';
    }

    /** null = boleh isi Tukar Faktur; string = alasan belum boleh. */
    public function fakturBlockedReason(): ?string
    {
        return match (true) {
            ! $this->isBaDone() => 'Berita acara belum diisi.',
            ! $this->isFullyActivated() => 'Masih ada akun Tricefy yang belum diaktivasi.',
            default => null,
        };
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