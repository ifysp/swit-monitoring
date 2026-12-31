<?php

namespace App\Services;

// File: app/Services/ReminderCollector.php  (FILE BARU — buat folder app/Services)
// Mengumpulkan pengingat yang JATUH HARI INI (sesuai aturan di config/swit.php → reminders).
// Setiap pengingat punya "key" unik; key yang sudah tercatat di reminder_logs tidak dikirim lagi.

use App\Enums\LicenseType;
use App\Enums\Product;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\TricefyAccounts\TricefyAccountResource;
use App\Models\Installation;
use App\Models\PaymentTerm;
use App\Models\ReminderLog;
use App\Models\VpLicense;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReminderCollector
{
    public function __construct(protected ?Carbon $today = null)
    {
        $this->today = ($today ?? now())->copy()->startOfDay();
    }

    /**
     * @return Collection<int, array{key: string, type: string, level: string, title: string, body: string, url: ?string}>
     */
    public function collect(): Collection
    {
        $items = collect()
            ->merge($this->paymentTerms())
            ->merge($this->tricefy())
            ->merge($this->temporaryLicenses());

        // buang yang sudah pernah dikirim
        $sent = ReminderLog::query()->whereIn('key', $items->pluck('key'))->pluck('key')->all();

        return $items->reject(fn (array $item) => in_array($item['key'], $sent, true))->values();
    }

    protected function daysUntil(Carbon $date): int
    {
        return (int) $this->today->diffInDays($date->copy()->startOfDay(), false);
    }

    // ================= TERMIN PENAGIHAN =================

    protected function paymentTerms(): Collection
    {
        $before = config('swit.reminders.payment_days_before', [7, 1, 0]);
        $every = max(1, (int) config('swit.reminders.payment_overdue_every', 7));

        return PaymentTerm::query()
            ->with('invoice.purchaseOrder.customer')
            ->whereHas('invoice')
            ->whereNull('paid_at')
            ->whereDate('due_date', '<=', $this->today->copy()->addDays(max($before))->toDateString())
            ->get()
            ->map(function (PaymentTerm $term) use ($before, $every): ?array {
                $days = $this->daysUntil($term->due_date);
                $invoice = $term->invoice;
                $who = $invoice?->purchaseOrder?->customer?->name;
                $what = "{$invoice?->invoice_number} {$term->label} · " . Rupiah::format($term->amount);

                if ($days >= 0 && in_array($days, $before, true)) {
                    return [
                        'key' => "term:{$term->id}:h{$days}",
                        'type' => 'Penagihan',
                        'level' => $days === 0 ? 'warning' : 'info',
                        'title' => $days === 0 ? "Jatuh tempo HARI INI — {$who}" : "Jatuh tempo {$days} hari lagi — {$who}",
                        'body' => "{$what} · jatuh tempo {$term->due_date->format('d/m/Y')}",
                        'url' => InvoiceResource::getUrl('view', ['record' => $term->invoice_id]),
                    ];
                }

                // terlambat: hari ke-1, lalu setiap $every hari
                $late = -$days;
                if ($late >= 1 && ($late === 1 || $late % $every === 0)) {
                    return [
                        'key' => "term:{$term->id}:late{$late}",
                        'type' => 'Penagihan',
                        'level' => 'danger',
                        'title' => "Terlambat {$late} hari — {$who}",
                        'body' => "{$what} · jatuh tempo {$term->due_date->format('d/m/Y')}",
                        'url' => InvoiceResource::getUrl('view', ['record' => $term->invoice_id]),
                    ];
                }

                return null;
            })
            ->filter()
            ->values();
    }

    // ================= KONTRAK TRICEFY =================

    protected function tricefy(): Collection
    {
        $before = config('swit.reminders.tricefy_days_before', [60, 30, 7, 0]);

        return Installation::query()->activeSite()
            ->with(['room.customer', 'activation'])
            ->where('product', Product::Tricefy->value)
            ->whereHas('activation', fn (Builder $a) => $a->whereDate('expires_at', '<=', $this->today->copy()->addDays(max($before))->toDateString())
                ->whereDate('expires_at', '>=', $this->today->toDateString()))
            ->get()
            ->map(function (Installation $installation) use ($before): ?array {
                $expires = $installation->activation->expires_at;
                $days = $this->daysUntil($expires);

                if (! in_array($days, $before, true)) {
                    return null;
                }

                $who = $installation->room?->customer?->name;

                return [
                    'key' => "tricefy:{$installation->id}:{$expires->toDateString()}:h{$days}",
                    'type' => 'Tricefy',
                    'level' => $days <= 7 ? 'danger' : 'warning',
                    'title' => $days === 0 ? "Kontrak Tricefy BERAKHIR HARI INI — {$who}" : "Kontrak Tricefy berakhir {$days} hari lagi — {$who}",
                    'body' => "{$installation->account_email} · berakhir {$expires->format('d/m/Y')} · siapkan PO/invoice perpanjangan",
                    'url' => TricefyAccountResource::getUrl('index', ['activeTab' => 'segera']),
                ];
            })
            ->filter()
            ->values();
    }

    // ================= LISENSI VIEWPOINT SEMENTARA =================

    protected function temporaryLicenses(): Collection
    {
        $every = max(1, (int) config('swit.reminders.temp_license_every', 30));

        return VpLicense::query()->activeSite()
            ->with('installation.room.customer')
            ->where('is_active', true)
            ->where('type', LicenseType::Temporary->value)
            ->get()
            ->map(function (VpLicense $license) use ($every): ?array {
                $age = (int) $license->issued_at->copy()->startOfDay()->diffInDays($this->today, false);

                if ($age < $every || $age % $every !== 0) {
                    return null;
                }

                $who = $license->installation?->room?->customer?->name;

                return [
                    'key' => "license:{$license->id}:d{$age}",
                    'type' => 'Lisensi',
                    'level' => 'warning',
                    'title' => "Lisensi ViewPoint sementara sudah {$age} hari — {$who}",
                    'body' => "Site {$license->installation?->site_id} masih memakai lisensi dari {$license->source_site_id}. Tanyakan lisensi asli ke principal.",
                    'url' => \App\Filament\Resources\ViewpointInstallations\ViewpointInstallationResource::getUrl('index', ['activeTab' => 'sementara']),
                ];
            })
            ->filter()
            ->values();
    }
}