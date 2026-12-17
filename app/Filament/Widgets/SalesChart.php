<?php

namespace App\Filament\Widgets;

// File: app/Filament/Widgets/SalesChart.php  (FILE BARU)
// Grafik 12 bulan: penjualan (harga final invoice) vs pembayaran diterima.

use App\Models\Invoice;
use App\Models\PaymentTerm;
use Filament\Widgets\ChartWidget;
use Filament\Support\RawJs;

class SalesChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Penjualan vs pembayaran diterima (12 bulan)';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $months = collect(range(11, 0))->map(fn (int $i) => now()->startOfMonth()->subMonthsNoOverflow($i));

        $sales = $months->map(fn ($m) => (int) Invoice::query()
            ->whereYear('invoice_date', $m->year)
            ->whereMonth('invoice_date', $m->month)
            ->sum('final_price'));

        $paid = $months->map(fn ($m) => (int) PaymentTerm::query()
            ->whereNotNull('paid_at')
            ->whereHas('invoice')
            ->whereYear('paid_at', $m->year)
            ->whereMonth('paid_at', $m->month)
            ->sum('amount'));

        return [
            'datasets' => [
                [
                    'label' => 'Penjualan',
                    'data' => $sales->all(),
                    'backgroundColor' => 'rgba(20, 184, 166, 0.75)',
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Pembayaran diterima',
                    'data' => $paid->all(),
                    'backgroundColor' => 'rgba(99, 102, 241, 0.55)',
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $months->map(fn ($m) => $m->locale('id')->translatedFormat('M y'))->all(),
        ];
    }

    /** Sumbu Y dalam juta rupiah agar mudah dibaca. */
    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                scales: {
                    y: {
                        ticks: {
                            callback: (value) => 'Rp ' + (value / 1000000).toLocaleString('id-ID') + ' jt',
                        },
                    },
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ctx.dataset.label + ': Rp ' + ctx.parsed.y.toLocaleString('id-ID'),
                        },
                    },
                },
            }
        JS);
    }
}