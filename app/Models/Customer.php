<?php

namespace App\Models;

// File: app/Models/Customer.php  (GANTI SELURUH ISI — versi R-03)

use App\Enums\CustomerType;
use App\Models\Concerns\CascadesSoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;
    use CascadesSoftDeletes;

    protected $fillable = [
        'name', 'type', 'city', 'province', 'address',
        'pic_name', 'pic_phone', 'pic_email', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => CustomerType::class,
        ];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    /** Semua instalasi (baru & data lama) di ruangan-ruangan customer ini (R-03). */
    public function installations(): HasManyThrough
    {
        return $this->hasManyThrough(Installation::class, Room::class);
    }

    /** Catatan kunjungan / troubleshoot (R-03). */
    public function serviceVisits(): HasMany
    {
        return $this->hasMany(ServiceVisit::class)->latest('visited_at')->latest('id');
    }

    /** Semua PC yang berada di ruangan-ruangan customer ini (R-01). */
    public function workstations(): HasManyThrough
    {
        return $this->hasManyThrough(Workstation::class, Room::class);
    }

    /** Ikut terhapus / dipulihkan bersama data ini. */
    public function cascadeDeletes(): array
    {
        return ['rooms', 'purchaseOrders', 'serviceVisits'];
    }

    protected static function booted(): void
    {
        static::saving(function (Customer $c) {
            $c->name = trim(preg_replace('/\s+/', ' ', $c->name));
        });

        // Hapus / pulihkan: ruangan, PO, kunjungan ikut — lihat cascadeDeletes() & trait CascadesSoftDeletes
    }
}