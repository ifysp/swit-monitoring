<?php

namespace App\Providers;

// File: app/Providers/AppServiceProvider.php  (GANTI SELURUH ISI — versi R-01)

use App\Models\Customer;
use App\Models\Installation;
use App\Models\Invoice;
use App\Models\PaymentTerm;
use App\Models\PurchaseOrder;
use App\Models\Room;
use App\Models\TricefyActivation;
use App\Models\UsgModel;
use App\Models\UsgUnit;
use App\Models\VpLicense;
use App\Models\Workstation;
use App\Observers\ActivityObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Kalender langsung tertutup setelah tanggal dipilih (semua form)
        \Filament\Forms\Components\DatePicker::configureUsing(
            fn (\Filament\Forms\Components\DatePicker $component) => $component->closeOnDateSelection()
        );

        // Log aktivitas (T-17): semua perubahan pada data berikut dicatat
        foreach ([
            Customer::class, Room::class, UsgModel::class, UsgUnit::class, Workstation::class,
            PurchaseOrder::class, Invoice::class, Installation::class, VpLicense::class, \App\Models\ServiceVisit::class,
            TricefyActivation::class, PaymentTerm::class,
        ] as $model) {
            $model::observe(ActivityObserver::class);
        }
    }
}