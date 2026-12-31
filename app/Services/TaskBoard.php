<?php

namespace App\Services;

// File: app/Services/TaskBoard.php  (FILE BARU — UI-01)
// Daftar "Perlu Dikerjakan" di Dashboard: kondisi SAAT INI yang butuh tindakan admin.
// (Beda dengan ReminderCollector yang hanya mengirim notifikasi pada hari-hari tertentu.)
// level: danger = mendesak, warning = minggu ini, gray = info.

use App\Enums\LicenseType;
use App\Enums\Product;
use App\Enums\VisitResult;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\ServiceVisits\ServiceVisitResource;
use App\Filament\Resources\TricefyAccounts\TricefyAccountResource;
use App\Models\Installation;
use App\Models\Invoice;
use App\Models\PaymentTerm;
use App\Models\ServiceVisit;
use App\Models\VpLicense;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TaskBoard
{
    /** Lisensi sementara dianggap mendesak setelah sekian hari. */
    public const TEMP_LICENSE_URGENT_DAYS = 30;

    /** Kontrak Tricefy mulai ditampilkan sekian hari sebelum berakhir. */
    public const TRICEFY_NOTICE_DAYS = 60;

    /**
     * @return Collection<int, array{level: string, title: string, subtitle: string, action: string, url: string, sort: int}>
     */
    public function all(): Collection
    {
        return collect()
            ->merge($this->paymentTerms())
            ->merge($this->temporaryLicenses())
            ->merge($this->visits())
            ->merge($this->tricefyPending())
            ->merge($this->uninstalledInvoices())
            ->merge($this->tricefyExpiring())
            ->sortBy([['rank', 'asc'], ['sort', 'asc']])
            ->values();
    }

    public function counts(): array
    {
        $all = $this->all();

        return [
            'all' => $all->count(),
            'danger' => $all->where('level', 'danger')->count(),
            'warning' => $all->where('level', 'warning')->count(),
        ];
    }

    protected function item(string $level, string $title, string $subtitle, string $action, string $url, int $sort = 0): array
    {
        $rank = ['danger' => 0, 'warning' => 1, 'gray' => 2][$level] ?? 3;

        return compact('level', 'title', 'subtitle', 'action', 'url', 'sort', 'rank');
    }

    protected function paymentTerms(): Collection
    {
        $today = now()->startOfDay();

        return PaymentTerm::query()
            ->with('invoice.purchaseOrder.customer')
            ->whereHas('invoice')
            ->whereNull('paid_at')
            ->whereDate('due_date', '<=', $today->copy()->addDays(7)->toDateString())
            ->orderBy('due_date')
            ->get()
            ->map(function (PaymentTerm $term) use ($today) {
                $days = (int) $today->diffInDays($term->due_date->copy()->startOfDay(), false);
                $invoice = $term->invoice;
                $title = match (true) {
                    $days < 0 => "{$term->label} Terlambat " . abs($days) . ' Hari · ' . Rupiah::format($term->amount),
                    $days === 0 => "{$term->label} Jatuh Tempo Hari Ini · " . Rupiah::format($term->amount),
                    default => "{$term->label} Jatuh Tempo {$days} Hari Lagi · " . Rupiah::format($term->amount),
                };

                return $this->item(
                    $days <= 0 ? 'danger' : 'warning',
                    $title,
                    "{$invoice?->invoice_number} · {$invoice?->purchaseOrder?->customer?->name}",
                    'Catat Bayar',
                    InvoiceResource::getUrl('view', ['record' => $term->invoice_id]),
                    $days,
                );
            });
    }

    protected function temporaryLicenses(): Collection
    {
        return VpLicense::query()->activeSite()
            ->with('installation.room.customer')
            ->where('is_active', true)
            ->where('type', LicenseType::Temporary->value)
            ->get()
            ->map(function (VpLicense $license) {
                $age = (int) $license->issued_at->copy()->startOfDay()->diffInDays(now()->startOfDay());
                $installation = $license->installation;

                return $this->item(
                    $age >= self::TEMP_LICENSE_URGENT_DAYS ? 'danger' : 'warning',
                    "Lisensi Sementara Dipakai {$age} Hari",
                    collect([
                        'Site ' . ($installation?->site_id ?? '-'),
                        $installation?->room?->customer?->name,
                        $license->source_site_id ? "Pinjam Dari Site {$license->source_site_id}" : null,
                    ])->filter()->implode(' · '),
                    'Ganti Ke Final',
                    \App\Filament\Resources\ViewpointInstallations\ViewpointInstallationResource::getUrl('index', ['activeTab' => 'sementara']),
                    -$age,
                );
            });
    }

    protected function visits(): Collection
    {
        return ServiceVisit::query()
            ->with('customer')
            ->whereHas('customer')
            ->where('result', '!=', VisitResult::Selesai->value)
            ->orderBy('visited_at')
            ->get()
            ->map(fn (ServiceVisit $visit) => $this->item(
                $visit->result === VisitResult::FollowUp ? 'danger' : 'warning',
                $visit->result === VisitResult::FollowUp ? 'Kunjungan Perlu Follow Up' : 'Kunjungan Masih Pending',
                collect([
                    $visit->customer?->name,
                    $visit->complaint ? str($visit->complaint)->limit(60)->toString() : null,
                    $visit->visited_at?->locale('id')->translatedFormat('j M'),
                ])->filter()->implode(' · '),
                'Buka Catatan',
                ServiceVisitResource::getUrl('index', ['activeTab' => 'belum']),
            ));
    }

    protected function tricefyPending(): Collection
    {
        return Installation::query()->activeSite()
            ->with(['room.customer', 'invoiceItem.invoice'])
            ->where('product', Product::Tricefy->value)
            ->whereDoesntHave('activation')
            ->get()
            ->groupBy(fn (Installation $installation) => $installation->room?->customer_id)
            ->map(function (Collection $group) {
                $first = $group->first();
                $count = $group->count();

                return $this->item(
                    'warning',
                    ($count > 1 ? "{$count} Akun" : 'Akun') . ' Tricefy Belum Diaktivasi',
                    collect([
                        $first->source_label,
                        $first->room?->customer?->name,
                        $first->installed_at ? 'Diinstal ' . $first->installed_at->locale('id')->translatedFormat('j M') : null,
                    ])->filter()->implode(' · '),
                    'Aktivasi',
                    TricefyAccountResource::getUrl('index', ['activeTab' => 'belum']),
                );
            })
            ->values();
    }

    protected function uninstalledInvoices(): Collection
    {
        return Invoice::query()
            ->with('purchaseOrder.customer')
            ->withCount(['items', 'items as installed_count' => fn (Builder $query) => $query->whereHas('installation')])
            ->whereHas('items', fn (Builder $query) => $query->whereDoesntHave('installation'))
            ->orderBy('invoice_date')
            ->get()
            ->map(fn (Invoice $invoice) => $this->item(
                'warning',
                'Invoice Belum Diinstal',
                "{$invoice->invoice_number} · {$invoice->purchaseOrder?->customer?->name} · "
                    . ($invoice->items_count - $invoice->installed_count) . " Dari {$invoice->items_count} Item",
                'Isi Instalasi',
                InvoiceResource::getUrl('view', ['record' => $invoice]),
            ));
    }

    protected function tricefyExpiring(): Collection
    {
        $today = now()->startOfDay();

        return Installation::query()->activeSite()
            ->with(['room.customer', 'activation'])
            ->where('product', Product::Tricefy->value)
            ->whereHas('activation', fn (Builder $query) => $query
                ->whereDate('expires_at', '>=', $today->toDateString())
                ->whereDate('expires_at', '<=', $today->copy()->addDays(self::TRICEFY_NOTICE_DAYS)->toDateString()))
            ->get()
            ->map(function (Installation $installation) use ($today) {
                $expires = $installation->activation->expires_at;
                $days = (int) $today->diffInDays($expires->copy()->startOfDay());

                return $this->item(
                    $days <= 7 ? 'danger' : 'gray',
                    "Kontrak Tricefy Berakhir Dalam {$days} Hari",
                    collect([
                        $installation->room?->customer?->name,
                        'Berakhir ' . $expires->locale('id')->translatedFormat('j M Y'),
                        'Siapkan PO Perpanjangan',
                    ])->filter()->implode(' · '),
                    'Lihat',
                    TricefyAccountResource::getUrl('index', ['activeTab' => 'segera']),
                    $days,
                );
            });
    }
}
