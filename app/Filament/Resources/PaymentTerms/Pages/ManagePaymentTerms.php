<?php

namespace App\Filament\Resources\PaymentTerms\Pages;

// File: app/Filament/Resources/PaymentTerms/Pages/ManagePaymentTerms.php  (FILE BARU)

use App\Filament\Resources\PaymentTerms\PaymentTermResource;
use App\Models\PaymentTerm;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManagePaymentTerms extends ManageRecords
{
    protected static string $resource = PaymentTermResource::class;

    protected ?string $subheading = 'Semua termin penagihan. Jadwal termin diatur dari detail invoice.';

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        $base = fn () => PaymentTermResource::getEloquentQuery();
        $today = now()->toDateString();
        $in30 = now()->addDays(30)->toDateString();

        return [
            'belum' => Tab::make('Belum dibayar')
                ->badge($base()->unpaid()->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('paid_at')),
            'terlambat' => Tab::make('Terlambat')
                ->badge($base()->overdue()->count())
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('paid_at')->whereDate('due_date', '<', $today)),
            '30hari' => Tab::make('30 hari ke depan')
                ->badge($base()->unpaid()->whereBetween('due_date', [$today, $in30])->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('paid_at')->whereBetween('due_date', [$today, $in30])),
            'lunas' => Tab::make('Lunas')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('paid_at')),
            'semua' => Tab::make('Semua'),
        ];
    }
}