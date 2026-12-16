<?php

namespace App\Filament\Resources\VpLicenses\Pages;

// File: app/Filament/Resources/VpLicenses/Pages/ManageVpLicenses.php  (FILE BARU)

use App\Enums\LicenseType;
use App\Filament\Resources\VpLicenses\VpLicenseResource;
use App\Models\VpLicense;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageVpLicenses extends ManageRecords
{
    protected static string $resource = VpLicenseResource::class;

    protected ?string $subheading = 'Upload lisensi pertama dari tabel Instalasi di detail invoice. Di sini untuk memantau & mengganti lisensi sementara ke final.';

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua'),
            'sementara' => Tab::make('Sementara')
                ->badge(VpLicense::where('is_active', true)->where('type', LicenseType::Temporary->value)->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', LicenseType::Temporary->value)),
            'final' => Tab::make('Final')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', LicenseType::Final->value)),
        ];
    }
}