<?php

namespace App\Models;

// File: app/Models/Invoice.php  (GANTI SELURUH ISI — versi T-14)

use App\Enums\PaymentMethod;
use App\Enums\Product;
use App\Support\Rupiah;
use App\Models\Concerns\CascadesSoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use SoftDeletes;
    use CascadesSoftDeletes;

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

    /**
     * Buat ulang jadwal termin otomatis: Cash = 1 termin, Cicilan = N termin dibagi rata
     * (sisa pembulatan masuk termin terakhir). Tidak dilakukan bila sudah ada pembayaran.
     */
    public function generatePaymentTerms(int $count, ?string $firstDue = null, int $intervalMonths = 1): void
    {
        if ($this->hasPayments()) {
            return;
        }

        $count = $this->payment_method === \App\Enums\PaymentMethod::Cash ? 1 : max(2, $count);
        $firstDue ??= ($this->invoice_date ?? now())->copy()->addDays(30)->toDateString();
        $terms = \App\Filament\Support\PaymentActions::split((int) $this->final_price, $count, $firstDue, max(1, $intervalMonths));

        \Illuminate\Support\Facades\DB::transaction(function () use ($terms) {
            $this->paymentTerms()->delete();
            foreach (array_values($terms) as $i => $term) {
                $this->paymentTerms()->create([
                    'term_number' => $i + 1,
                    'due_date' => $term['due_date'],
                    'amount' => $term['amount'],
                ]);
            }
        });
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
        return $this->isFullyInstalled() ? null : 'Semua Produk Harus Sudah Diinstal';
    }

    /** null = boleh isi Tukar Faktur; string = alasan belum boleh. */
    public function fakturBlockedReason(): ?string
    {
        return match (true) {
            ! $this->isBaDone() => 'Berita Acara Belum Diisi',
            ! $this->isFullyActivated() => 'Masih Ada Account Tricefy Yang Belum Diaktivasi',
            default => null,
        };
    }

    // ================= TAHAPAN (T-14) =================

    /**
     * 7 tahap invoice. Tiap tahap: key, label, done, date, note.
     * Urutan: Invoice → Instalasi → Aktivasi → Berita acara → Tukar faktur → Pembayaran → Clear
     */
    public function stages(): array
    {
        $itemCount = $this->items()->count();
        $installedCount = $this->installations()->count();

        $tricefyCount = $this->items()->where('product', Product::Tricefy->value)->count();
        $installationIds = $this->installations()->pluck('installations.id');
        $activatedCount = TricefyActivation::whereIn('installation_id', $installationIds)->count();

        $paid = $this->paymentTerms()->whereNotNull('paid_at');
        $termCount = $this->paymentTerms()->count();
        $paidCount = (clone $paid)->count();

        $fullyInstalled = $itemCount > 0 && $installedCount >= $itemCount;

        return [
            [
                'key' => 'invoice',
                'label' => 'Invoice',
                'done' => true,
                'date' => $this->invoice_date,
                'note' => Rupiah::format($this->final_price),
            ],
            [
                'key' => 'instalasi',
                'label' => 'Instalasi',
                'done' => $fullyInstalled,
                'date' => $fullyInstalled ? $this->installations()->max('installed_at') : null,
                'note' => "{$installedCount}/{$itemCount} produk",
            ],
            [
                'key' => 'aktivasi',
                'label' => 'Aktivasi',
                'done' => $fullyInstalled && $activatedCount >= $tricefyCount,
                'date' => $tricefyCount && $activatedCount >= $tricefyCount
                    ? TricefyActivation::whereIn('installation_id', $installationIds)->max('activated_at')
                    : null,
                'note' => $tricefyCount ? "{$activatedCount}/{$tricefyCount} akun Tricefy" : 'Tidak ada Tricefy',
            ],
            [
                'key' => 'ba',
                'label' => 'Berita acara',
                'done' => $this->isBaDone(),
                'date' => $this->ba_date,
                'note' => null,
            ],
            [
                'key' => 'faktur',
                'label' => 'Tukar faktur',
                'done' => $this->isFakturDone(),
                'date' => $this->faktur_date,
                'note' => $this->tax_invoice_number ? "FP {$this->tax_invoice_number}" : null,
            ],
            [
                'key' => 'pembayaran',
                'label' => 'Pembayaran',
                'done' => $paidCount > 0,
                'date' => (clone $paid)->min('paid_at'),
                'note' => $termCount ? "{$paidCount}/{$termCount} termin" : 'Jadwal belum dibuat',
            ],
            [
                'key' => 'clear',
                'label' => 'Clear',
                'done' => $this->isCleared(),
                'date' => $this->isCleared() ? (clone $paid)->max('paid_at') : null,
                'note' => $this->isCleared() ? 'Lunas' : 'Sisa ' . Rupiah::format($this->outstanding_amount),
            ],
        ];
    }

    /** Persentase tahap selesai, contoh 5 dari 7 = 71. */
    public function progressPercent(?array $stages = null): int
    {
        $stages ??= $this->stages();

        return (int) round(collect($stages)->where('done', true)->count() / count($stages) * 100);
    }

    /** Tahap yang sedang berjalan (tahap pertama yang belum selesai). */
    public function currentStage(?array $stages = null): ?array
    {
        return collect($stages ?? $this->stages())->firstWhere('done', false);
    }

    /** Petunjuk langkah berikutnya untuk admin. */
    public function nextStepHint(?array $stages = null): string
    {
        $current = $this->currentStage($stages);

        return match ($current['key'] ?? null) {
            'instalasi' => 'Isi data instalasi tiap produk di tab Instalasi.',
            'aktivasi' => 'Aktivasi akun Tricefy di tab Instalasi.',
            'ba' => 'Klik tombol "Berita acara" di kanan atas.',
            'faktur' => $this->fakturBlockedReason() ?? 'Klik tombol "Tukar faktur" di kanan atas.',
            'pembayaran' => $this->isScheduleValid()
                ? 'Catat pembayaran termin di tab Penagihan.'
                : 'Atur jadwal termin di tab Penagihan, lalu catat pembayaran.',
            'clear' => 'Sisa tagihan ' . Rupiah::format($this->outstanding_amount) . ' — catat pembayaran termin berikutnya di tab Penagihan.',
            default => 'Semua tahap selesai. 🎉',
        };
    }

    /** Customer diambil lewat PO. */
    public function getCustomerAttribute(): ?Customer
    {
        return $this->purchaseOrder?->customer;
    }

    /** Ikut terhapus / dipulihkan bersama data ini. */
    public function cascadeDeletes(): array
    {
        return ['installations'];
    }

    protected static function booted(): void
    {
        static::saving(function (Invoice $invoice) {
            $invoice->invoice_number = strtoupper(trim($invoice->invoice_number));
        });
    }
}
