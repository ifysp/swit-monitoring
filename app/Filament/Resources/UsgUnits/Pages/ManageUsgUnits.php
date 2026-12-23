<?php

namespace App\Filament\Resources\UsgUnits\Pages;

// File: app/Filament/Resources/UsgUnits/Pages/ManageUsgUnits.php  (FILE BARU)

use App\Filament\Resources\UsgModels\UsgModelResource;
use App\Filament\Resources\UsgUnits\UsgUnitResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;

class ManageUsgUnits extends ManageRecords
{
    protected static string $resource = UsgUnitResource::class;

    protected ?string $subheading = 'Unit USG milik RS per SN. USG ditambahkan dari form instalasi (pilih model & isi SN) dan otomatis tersambung ke PC ViewPoint.';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('models')
                ->label('Kelola model USG')
                ->icon('heroicon-o-rectangle-stack')
                ->color('gray')
                ->badge(fn () => \App\Models\UsgModel::query()->where('is_active', true)->count())
                ->url(UsgModelResource::getUrl()),
        ];
    }
}