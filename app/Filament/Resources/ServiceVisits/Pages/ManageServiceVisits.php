<?php

namespace App\Filament\Resources\ServiceVisits\Pages;

// File: app/Filament/Resources/ServiceVisits/Pages/ManageServiceVisits.php  (FILE BARU — R-03)

use App\Filament\Resources\ServiceVisits\ServiceVisitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageServiceVisits extends ManageRecords
{
    protected static string $resource = ServiceVisitResource::class;

    protected ?string $subheading = 'Riwayat kunjungan, troubleshoot & maintenance di customer.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Catat kunjungan')
                ->icon('heroicon-o-plus')
                ->modalWidth('3xl'),
        ];
    }
}
