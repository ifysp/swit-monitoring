<?php

namespace App\Models;

// File: app/Models/Workstation.php  (GANTI SELURUH ISI — versi R-01)
// Unit PC. Spesifikasi disimpan langsung di setiap PC (tidak ada lagi master "Spesifikasi PC").

use App\Enums\EquipmentStatus;
use App\Enums\PcOwnership;
use App\Models\Concerns\HasMovements;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Workstation extends Model
{
    use SoftDeletes, HasMovements;

    protected $fillable = [
        'ownership', 'device_type', 'asset_code', 'hostname', 'serial_number', 'ip_address', 'remote_id',
        'room_id', 'status', 'notes',
        'processor', 'motherboard', 'gpu', 'ram', 'monitor', 'os',
        'vendor', 'purchase_date', 'purchase_invoice', 'purchase_price', 'warranty_until',
        'handed_over_at', 'handed_over_invoice_id',
    ];

    protected function casts(): array
    {
        return [
            'device_type' => \App\Enums\DeviceType::class,
            'ownership' => PcOwnership::class,
            'status' => EquipmentStatus::class,
            'purchase_date' => 'date',
            'warranty_until' => 'date',
            'handed_over_at' => 'date',
            'purchase_price' => 'integer',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    public function drives(): HasMany
    {
        return $this->hasMany(WorkstationDrive::class)->orderBy('sort');
    }

    public function handedOverInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'handed_over_invoice_id')->withTrashed();
    }

    // ---------- scope ----------

    /** Stok SWIT yang masih di gudang (siap dikirim). */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('ownership', PcOwnership::StokSwit->value)->whereNull('room_id');
    }

    // ---------- tampilan ----------

    /** Nama tampilan, contoh: "PC-0003 · DESKTOP-RAD01" atau "USER01". */
    public function getDisplayNameAttribute(): string
    {
        return collect([$this->asset_code, $this->hostname ?: ($this->serial_number ? "SN {$this->serial_number}" : null)])
            ->filter()
            ->implode(' · ') ?: '#' . $this->getKey();
    }

    /** Ringkasan drive, contoh: "C: 256 GB SSD, D: 1 TB HDD". */
    public function getStorageSummaryAttribute(): ?string
    {
        $drives = $this->relationLoaded('drives') ? $this->drives : $this->drives()->get();

        return $drives->isEmpty() ? null : $drives->map->label->implode(', ');
    }

    /** Ringkasan spek 1 baris. */
    public function getSpecSummaryAttribute(): string
    {
        return collect([$this->processor, $this->ram, $this->storage_summary, $this->gpu])
            ->filter()
            ->implode(' · ') ?: 'Spesifikasi Belum Diisi';
    }

    /** Label untuk dropdown. */
    public function getLabelAttribute(): string
    {
        return $this->display_name . ' — ' . $this->spec_summary;
    }

    /**
     * Pasangan tukar: PC SWIT yang diserahkan sebagai pengganti PC milik RS (atau sebaliknya).
     * Dari instalasi dengan pilihan "PC Milik RS, Ditukar PC SWIT".
     */
    public function swapPartner(): ?Workstation
    {
        $installation = Installation::query()
            ->whereNotNull('delivered_workstation_id')
            ->whereColumn('workstation_id', '!=', 'delivered_workstation_id')
            ->where(fn ($query) => $query->where('workstation_id', $this->getKey())->orWhere('delivered_workstation_id', $this->getKey()))
            ->latest('id')
            ->first();

        if (! $installation) {
            return null;
        }

        $partnerId = (int) $installation->workstation_id === (int) $this->getKey()
            ? $installation->delivered_workstation_id
            : $installation->workstation_id;

        return static::find($partnerId);
    }

    protected static function booted(): void
    {
        static::saving(function (Workstation $w) {
            $w->hostname = $w->hostname ? strtoupper(trim($w->hostname)) : null;
            $w->serial_number = $w->serial_number ? strtoupper(trim($w->serial_number)) : null;
        });

        // Kode aset otomatis untuk PC yang dibeli SWIT: PC-0001, PC-0002, ...
        static::creating(function (Workstation $w) {
            $ownership = $w->ownership instanceof PcOwnership ? $w->ownership : PcOwnership::tryFrom((string) $w->ownership);

            if ($ownership?->isFromSwit() && blank($w->asset_code)) {
                $last = static::withTrashed()->where('asset_code', 'like', 'PC-%')->orderByDesc('asset_code')->value('asset_code');
                $w->asset_code = sprintf('PC-%04d', ((int) substr((string) $last, 3)) + 1);
            }
        });
    }
}
