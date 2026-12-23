<?php

namespace App\Filament\Resources\UsgModels\Pages;

// File: app/Filament/Resources/UsgModels/Pages/ManageUsgModels.php  (FILE BARU)

use App\Filament\Resources\UsgModels\UsgModelResource;
use App\Filament\Resources\UsgUnits\UsgUnitResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageUsgModels extends ManageRecords
{
    protected static string $resource = UsgModelResource::class;

    protected ?string $subheading = 'Daftar merk & model mesin USG. Saat instalasi cukup pilih model lalu isi SN.';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali ke Alat USG')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(UsgUnitResource::getUrl()),
            CreateAction::make()
                ->label('Tambah model USG')
                ->icon('heroicon-o-plus')
                ->createAnother(true)   // tombol "Simpan & tambah lagi" untuk input cepat
                ->modalWidth('lg'),
        ];
    }
}
