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


    /** Tab cepat: Semua / Di Customer / Belum Ditempatkan / Servis atau Rusak. */
    public function getTabs(): array
    {
        $base = fn () => UsgUnitResource::getEloquentQuery()->withoutTrashed();
        $broken = [\App\Enums\EquipmentStatus::Rusak->value, \App\Enums\EquipmentStatus::Ditarik->value];

        return [
            'semua' => \Filament\Schemas\Components\Tabs\Tab::make('Semua')->badge(fn () => $base()->count()),
            'customer' => \Filament\Schemas\Components\Tabs\Tab::make('Di Customer')
                ->modifyQueryUsing(fn ($query) => $query->whereNotNull('room_id'))
                ->badge(fn () => $base()->whereNotNull('room_id')->count()),
            'gudang' => \Filament\Schemas\Components\Tabs\Tab::make('Belum Ditempatkan')
                ->modifyQueryUsing(fn ($query) => $query->whereNull('room_id'))
                ->badge(fn () => $base()->whereNull('room_id')->count() ?: null)
                ->badgeColor('warning'),
            'rusak' => \Filament\Schemas\Components\Tabs\Tab::make('Servis / Rusak')
                ->modifyQueryUsing(fn ($query) => $query->whereIn('status', $broken))
                ->badge(fn () => $base()->whereIn('status', $broken)->count() ?: null)
                ->badgeColor('danger'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('models')
                ->label('Kelola Model USG')
                ->icon('heroicon-o-rectangle-stack')
                ->color('gray')
                ->badge(fn () => \App\Models\UsgModel::query()->where('is_active', true)->count())
                ->url(UsgModelResource::getUrl()),
        ];
    }
}