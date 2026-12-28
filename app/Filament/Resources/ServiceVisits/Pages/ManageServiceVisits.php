<?php

namespace App\Filament\Resources\ServiceVisits\Pages;

// File: app/Filament/Resources/ServiceVisits/Pages/ManageServiceVisits.php  (FILE BARU — R-03)

use App\Filament\Resources\ServiceVisits\ServiceVisitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageServiceVisits extends ManageRecords
{
    protected static string $resource = ServiceVisitResource::class;

    protected ?string $subheading = 'Riwayat Kunjungan, Troubleshoot & Maintenance Di Customer.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Catat Kunjungan')
                ->modalHeading('Catat Kunjungan')
                ->slideOver()
                ->icon('heroicon-o-plus')
                ->modalWidth('2xl'),
        ];
    }
}
