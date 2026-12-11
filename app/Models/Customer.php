<?php

namespace App\Models;

// File: app/Models/Customer.php  (FILE BARU)

use App\Enums\CustomerType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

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

    protected static function booted(): void
    {
        static::saving(function (Customer $c) {
            $c->name = trim(preg_replace('/\s+/', ' ', $c->name));
        });

        // Hapus customer (soft) -> ruangan ikut terhapus (soft)
        static::deleting(function (Customer $c) {
            if (! $c->isForceDeleting()) {
                $c->rooms()->each(fn (Room $r) => $r->delete());
            }
        });

        // Pulihkan customer -> ruangan ikut dipulihkan
        static::restoring(function (Customer $c) {
            $c->rooms()->onlyTrashed()->each(fn (Room $r) => $r->restore());
        });
    }
}