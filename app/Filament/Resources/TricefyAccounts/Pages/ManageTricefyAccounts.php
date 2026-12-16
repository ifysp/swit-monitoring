<?php

namespace App\Filament\Resources\TricefyAccounts\Pages;

// File: app/Filament/Resources/TricefyAccounts/Pages/ManageTricefyAccounts.php  (FILE BARU)

use App\Filament\Resources\TricefyAccounts\TricefyAccountResource;
use Filament\Resources\Pages\ManageRecords;

class ManageTricefyAccounts extends ManageRecords
{
    protected static string $resource = TricefyAccountResource::class;

    protected ?string $subheading = 'Akun Tricefy dari semua instalasi. Urutan: belum aktivasi, lalu yang paling dekat berakhir.';

    protected function getHeaderActions(): array
    {
        return [];
    }
}