<?php

namespace App\Filament\Resources\TricefyAccounts\Pages;

use App\Filament\Resources\TricefyAccounts\TricefyAccountResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ManageTricefyAccounts extends ManageRecords
{
    protected static string $resource = TricefyAccountResource::class;

    /** Tab cepat per status aktivasi. */
    public function getTabs(): array
    {
        $count = fn (string $status) => TricefyAccountResource::scopeStatus(TricefyAccountResource::getEloquentQuery(), $status)->count();
        $tab = fn (string $label, string $status, ?string $color = null) => Tab::make($label)
            ->modifyQueryUsing(fn ($query) => TricefyAccountResource::scopeStatus($query, $status))
            ->badge(fn () => $count($status) ?: null)
            ->badgeColor($color);

        return [
            'semua' => Tab::make('Semua')->badge(fn () => TricefyAccountResource::getEloquentQuery()->count()),
            'belum' => $tab('Belum Aktivasi', 'belum', 'danger'),
            'segera' => $tab('Segera Berakhir', 'segera', 'warning'),
            'berakhir' => $tab('Berakhir', 'berakhir', 'danger'),
            'aktif' => $tab('Aktif', 'aktif', 'success'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
