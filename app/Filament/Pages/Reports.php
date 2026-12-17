<?php

namespace App\Filament\Pages;

// File: app/Filament/Pages/Reports.php  (FILE BARU — di app/Filament/Pages, sama dengan Dashboard.php)
// Halaman Laporan: filter periode & customer, ringkasan, dan tombol unduh Excel.

use App\Enums\Product;
use App\Models\Customer;
use App\Models\Installation;
use App\Models\Invoice;
use App\Models\PaymentTerm;
use App\Support\ExcelExport;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use UnitEnum;

class Reports extends Page
{
    protected string $view = 'filament.pages.reports';

    protected static ?string $slug = 'laporan';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;
    protected static string|UnitEnum|null $navigationGroup = 'Lainnya';
    protected static ?string $navigationLabel = 'Laporan';
    protected static ?string $title = 'Laporan';
    protected static ?int $navigationSort = 1;

    // ---- filter (diikat ke input di halaman) ----
    public ?string $from = null;
    public ?string $until = null;
    public ?string $customerId = null;

    public function mount(): void
    {
        $this->from = now()->startOfYear()->toDateString();
        $this->until = now()->endOfYear()->toDateString();
    }

    public function setPeriod(string $period): void
    {
        [$this->from, $this->until] = match ($period) {
            'bulan' => [now()->startOfMonth(), now()->endOfMonth()],
            'bulan_lalu' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'tahun_lalu' => [now()->subYear()->startOfYear(), now()->subYear()->endOfYear()],
            default => [now()->startOfYear(), now()->endOfYear()],
        };

        $this->from = Carbon::parse($this->from)->toDateString();
        $this->until = Carbon::parse($this->until)->toDateString();
    }

    protected function periodLabel(): string
    {
        return Carbon::parse($this->from)->format('d/m/Y') . ' – ' . Carbon::parse($this->until)->format('d/m/Y');
    }

    // ================= QUERY =================

    protected function invoices(): Collection
    {
        return Invoice::query()
            ->with(['purchaseOrder.customer', 'items', 'paymentTerms'])
            ->whereBetween('invoice_date', [$this->from, $this->until])
            ->when($this->customerId, fn (Builder $q) => $q->whereHas('purchaseOrder', fn (Builder $po) => $po->where('customer_id', $this->customerId)))
            ->orderBy('invoice_date')
            ->get();
    }

    protected function terms(): Collection
    {
        return PaymentTerm::query()
            ->with('invoice.purchaseOrder.customer')
            ->whereHas('invoice')
            ->whereBetween('due_date', [$this->from, $this->until])
            ->when($this->customerId, fn (Builder $q) => $q->whereHas('invoice.purchaseOrder', fn (Builder $po) => $po->where('customer_id', $this->customerId)))
            ->orderBy('due_date')
            ->get();
    }

    protected function paidInPeriod(): Builder
    {
        return PaymentTerm::query()
            ->whereHas('invoice')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$this->from, $this->until])
            ->when($this->customerId, fn (Builder $q) => $q->whereHas('invoice.purchaseOrder', fn (Builder $po) => $po->where('customer_id', $this->customerId)));
    }

    protected function paidOf(Invoice $invoice): int
    {
        return (int) $invoice->paymentTerms->whereNotNull('paid_at')->sum('amount');
    }

    // ================= DATA UNTUK HALAMAN =================

    protected function getViewData(): array
    {
        $invoices = $this->invoices();

        $sales = (int) $invoices->sum('final_price');
        $paidOfThese = (int) $invoices->sum(fn (Invoice $i) => $this->paidOf($i));
        $received = (int) $this->paidInPeriod()->sum('amount');

        $byMonth = $invoices
            ->groupBy(fn (Invoice $i) => $i->invoice_date->format('Y-m'))
            ->map(fn (Collection $group, string $ym) => [
                'label' => Carbon::parse($ym . '-01')->locale('id')->translatedFormat('F Y'),
                'count' => $group->count(),
                'sales' => (int) $group->sum('final_price'),
                'received' => (int) $this->paidInPeriod()
                    ->whereYear('paid_at', substr($ym, 0, 4))
                    ->whereMonth('paid_at', substr($ym, 5, 2))
                    ->sum('amount'),
            ])
            ->values();

        $byCustomer = $invoices
            ->groupBy(fn (Invoice $i) => $i->purchaseOrder?->customer?->name ?? '-')
            ->map(fn (Collection $group, string $name) => [
                'name' => $name,
                'count' => $group->count(),
                'sales' => (int) $group->sum('final_price'),
                'paid' => (int) $group->sum(fn (Invoice $i) => $this->paidOf($i)),
            ])
            ->map(fn (array $row) => [...$row, 'outstanding' => max(0, $row['sales'] - $row['paid'])])
            ->sortByDesc('sales')
            ->values();

        $items = $invoices->flatMap->items;
        $byProduct = collect(Product::cases())->map(fn (Product $p) => [
            'label' => $p->getLabel(),
            'count' => $items->where('product', $p)->count(),
        ]);

        return [
            'customers' => Customer::query()->orderBy('name')->pluck('name', 'id'),
            'periodLabel' => $this->periodLabel(),
            'totals' => [
                'count' => $invoices->count(),
                'sales' => Rupiah::format($sales),
                'paid' => Rupiah::format($paidOfThese),
                'outstanding' => Rupiah::format(max(0, $sales - $paidOfThese)),
                'received' => Rupiah::format($received),
            ],
            'byMonth' => $byMonth,
            'byCustomer' => $byCustomer,
            'byProduct' => $byProduct,
        ];
    }

    // ================= EXPORT EXCEL =================

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('exportInvoices')
                    ->label('Invoice (periode ini)')
                    ->icon(Heroicon::OutlinedReceiptPercent)
                    ->action(fn () => $this->exportInvoices()),
                Action::make('exportTerms')
                    ->label('Penagihan / termin (periode ini)')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->action(fn () => $this->exportTerms()),
                Action::make('exportAssets')
                    ->label('Daftar instalasi & aset (semua)')
                    ->icon(Heroicon::OutlinedComputerDesktop)
                    ->action(fn () => $this->exportAssets()),
                Action::make('exportCustomers')
                    ->label('Daftar customer (semua)')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->action(fn () => $this->exportCustomers()),
            ])
                ->label('Unduh Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->button()
                ->color('primary'),
        ];
    }

    public function exportInvoices()
    {
        $rows = $this->invoices()->map(function (Invoice $i) {
            $paid = $this->paidOf($i);

            return [
                $i->invoice_number,
                $i->invoice_date,
                $i->purchaseOrder?->customer?->name,
                $i->purchaseOrder?->po_number,
                $i->items->map(fn ($item) => $item->product->getLabel() . ($item->summary ? " ({$item->summary})" : ''))->implode('; '),
                (int) $i->final_price,
                $i->payment_method,
                $paid,
                max(0, (int) $i->final_price - $paid),
                $i->ba_date,
                $i->faktur_date,
                $i->progressPercent() . '%',
                $i->currentStage()['label'] ?? 'Selesai',
            ];
        });

        return ExcelExport::download('laporan-invoice', [
            'No. invoice', 'Tanggal', 'Customer', 'No. PO', 'Produk', 'Harga final', 'Cara bayar',
            'Terbayar', 'Sisa', 'Tanggal BA', 'Tanggal tukar faktur', 'Progres', 'Tahap',
        ], $rows, 'Laporan invoice ' . $this->periodLabel());
    }

    public function exportTerms()
    {
        $rows = $this->terms()->map(fn (PaymentTerm $t) => [
            $t->invoice?->invoice_number,
            $t->invoice?->purchaseOrder?->customer?->name,
            $t->term_number,
            $t->due_date,
            (int) $t->amount,
            PaymentTerm::statusLabel($t->status),
            $t->paid_at,
            $t->notes,
        ]);

        return ExcelExport::download('laporan-penagihan', [
            'No. invoice', 'Customer', 'Termin', 'Jatuh tempo', 'Nominal', 'Status', 'Tanggal bayar', 'Catatan',
        ], $rows, 'Laporan penagihan (jatuh tempo ' . $this->periodLabel() . ')');
    }

    public function exportAssets()
    {
        $rows = Installation::query()
            ->with(['room.customer', 'usgUnit.usgModel', 'workstation.pcSpec', 'invoiceItem.invoice', 'activeLicense', 'activation'])
            ->when($this->customerId, fn (Builder $q) => $q->whereHas('room', fn (Builder $r) => $r->where('customer_id', $this->customerId)))
            ->get()
            ->sortBy(fn (Installation $i) => ($i->room?->customer?->name ?? '') . ($i->room?->name ?? ''))
            ->map(fn (Installation $i) => [
                $i->room?->customer?->name,
                $i->room?->name,
                $i->invoiceItem?->product,
                $i->invoiceItem?->summary,
                $i->invoiceItem?->invoice?->invoice_number,
                $i->installed_at,
                $i->usgUnit?->serial_number,
                $i->usgUnit?->usgModel?->full_name,
                $i->workstation?->hostname,
                $i->workstation?->pcSpec?->source,
                $i->app_version,
                $i->site_id,
                $i->activeLicense?->type,
                $i->account_email,       // password TIDAK ikut diekspor
                $i->activation?->activated_at,
                $i->activation?->expires_at,
            ]);

        return ExcelExport::download('daftar-instalasi', [
            'Customer', 'Ruangan', 'Produk', 'Paket', 'No. invoice', 'Tanggal instalasi',
            'SN USG', 'Model USG', 'PC', 'Asal PC', 'Versi VP', 'Site ID', 'Lisensi',
            'Akun Tricefy', 'Aktif sejak', 'Berakhir',
        ], $rows->values(), 'Daftar instalasi & aset');
    }

    public function exportCustomers()
    {
        $rows = Customer::query()
            ->withCount('rooms')
            ->when($this->customerId, fn (Builder $q) => $q->whereKey($this->customerId))
            ->orderBy('name')
            ->get()
            ->map(fn (Customer $c) => [
                $c->name, $c->type, $c->city, $c->province, $c->address,
                $c->pic_name, $c->pic_phone, $c->pic_email, $c->rooms_count, $c->notes,
            ]);

        return ExcelExport::download('daftar-customer', [
            'Nama', 'Tipe', 'Kota', 'Provinsi', 'Alamat', 'PIC', 'Telepon', 'Email', 'Jumlah ruangan', 'Catatan',
        ], $rows, 'Daftar customer');
    }
}