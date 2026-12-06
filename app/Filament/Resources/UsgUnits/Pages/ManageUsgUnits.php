<?php

namespace App\Filament\Resources\UsgUnits\Pages;

// File: app/Filament/Resources/UsgUnits/Pages/ManageUsgUnits.php  (FILE BARU)

use App\Filament\Resources\UsgUnits\UsgUnitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageUsgUnits extends ManageRecords
{
    protected static string $resource = UsgUnitResource::class;

    protected ?string $subheading = 'Unit mesin USG per SN. Lokasi diubah lewat tombol "Pindah ruangan" agar riwayatnya tercatat.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah alat USG')
                ->icon('heroicon-o-plus')
                ->createAnother(true)
                ->modalWidth('2xl'),
        ];
    }
}