<?php

namespace App\Filament\Resources\ViewpointInstallations\Pages;

use App\Enums\LicenseType;
use App\Filament\Resources\ViewpointInstallations\ViewpointInstallationResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ManageViewpointInstallations extends ManageRecords
{
    protected static string $resource = ViewpointInstallationResource::class;

    /** Tab cepat per status lisensi. */
    public function getTabs(): array
    {
        $base = fn () => ViewpointInstallationResource::getEloquentQuery();
        $none = fn ($query) => $query->whereDoesntHave('activeLicense');
        $type = fn (LicenseType $type) => fn ($query) => $query->whereHas('activeLicense', fn ($query) => $query->where('type', $type->value));

        return [
            'semua' => Tab::make('Semua')->badge(fn () => $base()->count()),
            'belum' => Tab::make('Belum Ada Lisensi')
                ->modifyQueryUsing($none)
                ->badge(fn () => $none($base())->count() ?: null)
                ->badgeColor('danger'),
            'sementara' => Tab::make('Sementara')
                ->modifyQueryUsing($type(LicenseType::Temporary))
                ->badge(fn () => $type(LicenseType::Temporary)($base())->count() ?: null)
                ->badgeColor('warning'),
            'final' => Tab::make('Final')
                ->modifyQueryUsing($type(LicenseType::Final))
                ->badge(fn () => $type(LicenseType::Final)($base())->count()),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
