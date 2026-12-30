<?php

namespace App\Filament\Resources\Workstations\Pages;

// File: app/Filament/Resources/Workstations/Pages/ManageWorkstations.php  (GANTI SELURUH ISI — versi R-01)

use App\Enums\EquipmentStatus;
use App\Enums\PcOwnership;
use App\Filament\Resources\Workstations\WorkstationResource;
use App\Models\Workstation;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageWorkstations extends ManageRecords
{
    protected static string $resource = WorkstationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            WorkstationResource::addStockAction(),
        ];
    }

    public function getTabs(): array
    {
        $count = fn (callable $scope) => $scope(Workstation::query())->count();

        $stock = fn (Builder $query) => $query->where('ownership', PcOwnership::StokSwit->value)->whereNull('room_id');
        $handed = fn (Builder $query) => $query->where('ownership', PcOwnership::Diserahkan->value);
        $rs = fn (Builder $query) => $query->where('ownership', PcOwnership::MilikRs->value);
        $service = fn (Builder $query) => $query->where('status', EquipmentStatus::Rusak->value);

        return [
            'semua' => Tab::make('Semua')->badge($count(fn (Builder $query) => $query)),
            'stok' => Tab::make('Stok Gudang')->badge($count($stock))->badgeColor('primary')->modifyQueryUsing($stock),
            'diserahkan' => Tab::make('Diserahkan Ke RS')->badge($count($handed))->modifyQueryUsing($handed),
            'milik_rs' => Tab::make('Milik RS')->badge($count($rs))->modifyQueryUsing($rs),
            'servis' => Tab::make('Rusak')->badge($count($service))->badgeColor('danger')->modifyQueryUsing($service),
        ];
    }
}
