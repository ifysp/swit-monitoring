<?php

namespace App\Observers;

// File: app/Observers/ActivityObserver.php  (FILE BARU — buat folder app/Observers)
// Mencatat setiap tambah/ubah/hapus/pulihkan data ke tabel activity_logs.
// Didaftarkan untuk banyak model sekaligus di AppServiceProvider.

use App\Models\ActivityLog;
use App\Models\Installation;
use App\Models\PaymentTerm;
use App\Models\Room;
use App\Models\TricefyActivation;
use App\Models\VpLicense;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

class ActivityObserver
{
    /** Kolom yang tidak perlu dicatat. */
    protected const IGNORED = ['updated_at', 'created_at', 'remember_token'];

    /** Kolom rahasia: dicatat "diubah", nilainya tidak disimpan. */
    protected const SECRET = ['email_password', 'tricefy_password', 'password'];

    public function created(Model $model): void
    {
        $this->log($model, 'created', $this->snapshot($model));
    }

    public function updated(Model $model): void
    {
        $changes = [];

        foreach ($model->getChanges() as $field => $new) {
            if (in_array($field, self::IGNORED, true)) {
                continue;
            }

            // soft delete / restore dicatat oleh event deleted/restored
            if ($field === 'deleted_at') {
                continue;
            }

            $changes[$field] = in_array($field, self::SECRET, true)
                ? ['old' => '••••', 'new' => '•••• (diubah)']
                : ['old' => $model->getOriginal($field) === null ? null : $this->plain($model->getRawOriginal($field)), 'new' => $this->plain($model->getAttributes()[$field] ?? $new)];
        }

        if ($changes) {
            $this->log($model, 'updated', $changes);
        }
    }

    public function deleted(Model $model): void
    {
        $isForce = method_exists($model, 'isForceDeleting') && $model->isForceDeleting();
        $this->log($model, $isForce ? 'force_deleted' : 'deleted', null);
    }

    public function restored(Model $model): void
    {
        $this->log($model, 'restored', null);
    }

    // ================= helper =================

    protected function snapshot(Model $model): array
    {
        $data = [];

        foreach ($model->getAttributes() as $field => $value) {
            if (in_array($field, [...self::IGNORED, 'id', 'deleted_at'], true) || $value === null || $value === '') {
                continue;
            }

            $data[$field] = ['old' => null, 'new' => in_array($field, self::SECRET, true) ? '••••' : $this->plain($value)];
        }

        return $data;
    }

    protected function plain(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return is_scalar($value) || $value === null ? $value : json_encode($value);
    }

    /** Label singkat data, contoh "INV-0001", "SN0001", "INV-0001 termin 2". */
    protected function label(Model $model): string
    {
        try {
            return match (true) {
                $model instanceof PaymentTerm => ($model->invoice?->invoice_number ?? '?') . ' termin ' . $model->term_number,
                $model instanceof Installation => ($model->invoiceItem?->product?->getLabel() ?? 'Produk') . ' — ' . ($model->invoiceItem?->invoice?->invoice_number ?? '?'),
                $model instanceof TricefyActivation => $model->installation?->account_email ?? '#' . $model->getKey(),
                $model instanceof VpLicense => 'Site ' . ($model->installation?->site_id ?? '?'),
                $model instanceof Room => ($model->customer?->name ?? '?') . ' — ' . $model->name,
                default => (string) ($model->invoice_number
                    ?? $model->po_number
                    ?? $model->serial_number
                    ?? $model->hostname
                    ?? $model->name
                    ?? $model->model
                    ?? '#' . $model->getKey()),
            };
        } catch (Throwable) {
            return '#' . $model->getKey();
        }
    }

    protected function log(Model $model, string $event, ?array $changes): void
    {
        try {
            ActivityLog::create([
                'user_id' => Auth::id(),
                'event' => $event,
                'subject_type' => $model::class,
                'subject_id' => $model->getKey(),
                'subject_label' => str($this->label($model))->limit(250)->toString(),
                'changes' => $changes,
            ]);
        } catch (Throwable $e) {
            // log aktivitas tidak boleh menggagalkan penyimpanan data utama
            report($e);
        }
    }
}