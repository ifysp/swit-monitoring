<?php

namespace App\Models\Concerns;

// File: app/Models/Concerns/CascadesSoftDeletes.php  (FILE BARU — R-03)
// Hapus (soft) induk → semua anak ikut terhapus. Pulihkan induk → anak yang ikut terhapus bersamanya ikut pulih.
// Anak yang sudah dihapus sendiri SEBELUM induknya tidak ikut dipulihkan (dibedakan dari waktu hapus).
// Model yang memakai trait ini cukup punya method: protected function cascadeDeletes(): array { return ['rooms', ...]; }
// Hapus PERMANEN induk → semua anak (termasuk yang sudah di tempat sampah) ikut terhapus permanen.

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

trait CascadesSoftDeletes
{
    public static function bootCascadesSoftDeletes(): void
    {
        static::deleting(function (Model $parent) {
            if (method_exists($parent, 'isForceDeleting') && $parent->isForceDeleting()) {
                return;
            }

            foreach ($parent->cascadeDeletes() as $relation) {
                $parent->{$relation}()->get()->each(fn (Model $child) => $child->delete());
            }
        });

        static::forceDeleting(function (Model $parent) {
            foreach ($parent->cascadeDeletes() as $relation) {
                $parent->{$relation}()->withTrashed()->get()->each(fn (Model $child) => $child->forceDelete());
            }
        });

        static::restoring(function (Model $parent) {
            $deletedAt = $parent->getOriginal($parent->getDeletedAtColumn());
            // Anak dianggap "ikut terhapus bersama induk" bila dihapus paling cepat 10 detik sebelum induk
            $since = $deletedAt ? Carbon::parse($deletedAt)->subSeconds(10) : null;

            foreach ($parent->cascadeDeletes() as $relation) {
                $parent->{$relation}()
                    ->onlyTrashed()
                    ->when($since, fn ($query) => $query->where($query->getModel()->getQualifiedDeletedAtColumn(), '>=', $since))
                    ->get()
                    ->each(fn (Model $child) => $child->restore());
            }
        });
    }
}
