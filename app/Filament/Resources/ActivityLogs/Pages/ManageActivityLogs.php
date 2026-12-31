<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageActivityLogs extends ManageRecords
{
    protected static string $resource = ActivityLogResource::class;

    public function getTabs(): array
    {
        $tab = fn (string $label, array $events) => Tab::make($label)
            ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('event', $events))
            ->badge(fn () => \App\Models\ActivityLog::query()->whereIn('event', $events)->count())
            ->badgeColor('gray');

        return [
            'semua' => Tab::make('Semua'),
            'tambah' => $tab('Tambah', ['created']),
            'ubah' => $tab('Ubah', ['updated']),
            'hapus' => $tab('Hapus', ['deleted', 'force_deleted']),
            'pulihkan' => $tab('Pulihkan', ['restored']),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}