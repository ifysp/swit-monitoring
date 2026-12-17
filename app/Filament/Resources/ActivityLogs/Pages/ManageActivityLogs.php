<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

// File: app/Filament/Resources/ActivityLogs/Pages/ManageActivityLogs.php  (FILE BARU)

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use Filament\Resources\Pages\ManageRecords;

class ManageActivityLogs extends ManageRecords
{
    protected static string $resource = ActivityLogResource::class;

    protected ?string $subheading = 'Semua penambahan, perubahan, dan penghapusan data tercatat otomatis.';

    protected function getHeaderActions(): array
    {
        return [];
    }
}