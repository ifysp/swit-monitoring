<?php

namespace App\Filament\Pages;

// File: app/Filament/Pages/Dashboard.php  (FILE BARU — buat folder app/Filament/Pages)
// Halaman Dasbor: judul tanggal hari ini + tombol cepat. Widget diambil otomatis dari app/Filament/Widgets.

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    public function getTitle(): string|Htmlable
    {
        return now()->locale('id')->translatedFormat('l, j F Y');
    }

    public function getSubheading(): ?string
    {
        $hour = (int) now()->format('H');
        $greet = match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        return $greet . ', ' . auth()->user()?->name . '.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newCustomer')
                ->label('Customer baru')
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->color('gray')
                ->url(CustomerResource::getUrl('create')),
            Action::make('newPo')
                ->label('PO baru')
                ->icon(Heroicon::OutlinedPlus)
                ->url(PurchaseOrderResource::getUrl('create')),
        ];
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}