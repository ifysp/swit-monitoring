<?php

namespace App\Filament\Pages;

// File: app/Filament/Pages/Dashboard.php  (FILE BARU — buat folder app/Filament/Pages)
// Halaman Dashboard: judul tanggal hari ini, salam + jumlah tugas, tombol cepat, widget pilihan (UI-01).

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Filament\Widgets\SalesChart;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TaskBoardWidget;
use App\Filament\Widgets\TemporaryLicensesTable;
use App\Filament\Widgets\TricefyAttentionTable;
use App\Services\TaskBoard;
use Illuminate\Support\HtmlString;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Dashboard';

    public function getWidgets(): array
    {
        return [
            StatsOverview::class,
            TaskBoardWidget::class,
            SalesChart::class,
            TricefyAttentionTable::class,
            TemporaryLicensesTable::class,
        ];
    }

    public function getTitle(): string|Htmlable
    {
        return now()->locale('id')->translatedFormat('l, j F Y');
    }

    public function getSubheading(): string|Htmlable|null
    {
        $hour = (int) now()->format('H');
        $greet = match (true) {
            $hour < 11 => 'Selamat Pagi',
            $hour < 15 => 'Selamat Siang',
            $hour < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };

        $greeting = e($greet . ', ' . auth()->user()?->name . '.');
        $count = app(TaskBoard::class)->all()->count();

        return new HtmlString($count
            ? $greeting . ' Ada <b style="color:var(--warning-500,#f59e0b)">' . $count . ' Hal</b> Yang Perlu Dikerjakan.'
            : $greeting . ' Tidak Ada Yang Perlu Dikerjakan Hari Ini.');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newCustomer')
                ->label('Customer Baru')
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->color('gray')
                ->url(CustomerResource::getUrl('create')),
            Action::make('newPo')
                ->label('PO Baru')
                ->icon(Heroicon::OutlinedPlus)
                ->url(PurchaseOrderResource::getUrl('create')),
        ];
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}