<?php

namespace App\Filament\Resources\Workstations\Pages;

// File: app/Filament/Resources/Workstations/Pages/ManageWorkstations.php  (FILE BARU)

use App\Filament\Resources\Workstations\WorkstationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageWorkstations extends ManageRecords
{
    protected static string $resource = WorkstationResource::class;

    protected ?string $subheading = 'Unit PC workstation/server. Lokasi diubah lewat tombol "Pindah ruangan" agar riwayatnya tercatat.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah PC')
                ->icon('heroicon-o-plus')
                ->createAnother(true)
                ->modalWidth('2xl'),
        ];
    }
}