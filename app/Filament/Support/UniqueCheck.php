<?php

namespace App\Filament\Support;

// Cek data dobel (termasuk yang ada di Data Terhapus) → tampil sebagai pesan error di form, bukan error sistem.

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UniqueCheck
{
    /**
     * @param  class-string<Model>  $model
     * @param  string  $label  nama field di pesan, mis. "No. Invoice"
     * @param  (Closure(Builder): mixed)|null  $scope  batasan tambahan, mis. per customer
     */
    public static function rule(string $model, string $column, string $label, ?Model $ignore = null, ?Closure $scope = null, bool $upper = false): Closure
    {
        return function (string $attribute, $value, Closure $fail) use ($model, $column, $label, $ignore, $scope, $upper) {
            $value = trim((string) $value);
            if ($value === '') {
                return;
            }
            if ($upper) {
                $value = strtoupper($value);
            }

            $existing = $model::query()
                ->withTrashed()
                ->where($column, $value)
                ->when($ignore?->getKey(), fn (Builder $query, $id) => $query->whereKeyNot($id))
                ->when($scope, fn (Builder $query) => $scope($query))
                ->first();

            if (! $existing) {
                return;
            }

            $fail($existing->trashed()
                ? "{$label} {$value} Ada Di Data Terhapus. Pulihkan Lewat Filter \"Data Terhapus\" Atau Pakai {$label} Lain."
                : "{$label} {$value} Sudah Dipakai.");
        };
    }
}
