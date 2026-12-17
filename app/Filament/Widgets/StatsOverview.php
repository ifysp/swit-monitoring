<?php

namespace App\Filament\Widgets;

// File: app/Filament/Widgets/StatsOverview.php  (FILE BARU — buat folder app/Filament/Widgets)
// 6 kartu angka di atas dasbor.

use App\Enums\Product;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\PaymentTerms\PaymentTermResource;
use App\Filament\Resources\TricefyAccounts\TricefyAccountResource;
use App\Models\Customer;
use App\Models\Installation;
use App\Models\Invoice;
use App\Models\PaymentTerm;
use App\Support\Rupiah;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    /** Tidak perlu refresh otomatis tiap 5 detik. */
    protected ?string $pollingInterval = null;

    protected function getColumns(): int|array|null
    {
        return ['default' => 1, 'md' => 3];
    }

    /** Total penjualan (harga final invoice) per bulan, 6 bulan terakhir — untuk grafik mini. */
    protected function salesTrend(): array
    {
        return collect(range(5, 0))
            ->map(fn (int $i) => (int) Invoice::query()
                ->whereYear('invoice_date', now()->subMonthsNoOverflow($i)->year)
                ->whereMonth('invoice_date', now()->subMonthsNoOverflow($i)->month)
                ->sum('final_price'))
            ->all();
    }

    protected function paidQuery(): Builder
    {
        return PaymentTerm::query()->whereNotNull('paid_at')->whereHas('invoice');
    }

    protected function getStats(): array
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        // --- Penjualan & pembayaran ---
        $salesMonth = Invoice::query()->whereBetween('invoice_date', [$monthStart, $monthEnd]);
        $salesMonthTotal = (int) (clone $salesMonth)->sum('final_price');
        $salesMonthCount = (clone $salesMonth)->count();

        $paidMonth = (int) $this->paidQuery()->whereBetween('paid_at', [$monthStart, $monthEnd])->sum('amount');

        $receivable = max(0, (int) Invoice::query()->sum('final_price') - (int) $this->paidQuery()->sum('amount'));
        $overdueCount = PaymentTerm::query()->overdue()->whereHas('invoice')->count();

        // --- Produk ---
        $vpInstalled = Installation::query()
            ->whereHas('invoiceItem', fn (Builder $item) => $item->where('product', Product::Viewpoint->value))
            ->count();

        $tricefyActive = Installation::query()
            ->whereHas('activation', fn (Builder $a) => $a->whereDate('expires_at', '>=', now()->toDateString()))
            ->count();
        $tricefyPending = Installation::query()
            ->whereHas('invoiceItem', fn (Builder $item) => $item->where('product', Product::Tricefy->value))
            ->whereDoesntHave('activation')
            ->count();

        return [
            Stat::make('Customer / Site', Customer::count())
                ->description('Rumah sakit & klinik')
                ->descriptionIcon(Heroicon::OutlinedBuildingOffice2)
                ->url(CustomerResource::getUrl()),

            Stat::make('ViewPoint 6 terinstal', $vpInstalled)
                ->description('Total lisensi terpasang')
                ->descriptionIcon(Heroicon::OutlinedComputerDesktop)
                ->color('primary'),

            Stat::make('Tricefy aktif', $tricefyActive)
                ->description($tricefyPending ? "{$tricefyPending} menunggu aktivasi" : 'Semua sudah aktivasi')
                ->descriptionIcon($tricefyPending ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedCheckCircle)
                ->color($tricefyPending ? 'warning' : 'success')
                ->url(TricefyAccountResource::getUrl()),

            Stat::make('Penjualan bulan ini', Rupiah::format($salesMonthTotal))
                ->description("{$salesMonthCount} invoice terbit · " . now()->locale('id')->translatedFormat('F Y'))
                ->descriptionIcon(Heroicon::OutlinedArrowTrendingUp)
                ->chart($this->salesTrend())
                ->color('primary')
                ->url(InvoiceResource::getUrl()),

            Stat::make('Pembayaran diterima bulan ini', Rupiah::format($paidMonth))
                ->description('Termin yang dicatat lunas')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success'),

            Stat::make('Sisa piutang', Rupiah::format($receivable))
                ->description($overdueCount ? "{$overdueCount} termin terlambat" : 'Tidak ada termin terlambat')
                ->descriptionIcon($overdueCount ? Heroicon::OutlinedExclamationCircle : Heroicon::OutlinedCheckCircle)
                ->color($overdueCount ? 'danger' : 'gray')
                ->url(PaymentTermResource::getUrl()),
        ];
    }
}