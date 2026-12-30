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


    /** Tab per seri: Semua / Voluson / Logiq / Vivid / Versana / Venue / Lainnya. */
    public function getTabs(): array
    {
        $main = ['Voluson', 'Logiq', 'Vivid', 'Versana', 'Venue'];
        $base = fn () => \App\Models\UsgModel::query();
        $series = fn (string $name) => fn ($query) => $query->where('model', 'like', $name . '%');
        $other = fn ($query) => $query->where(fn ($query) => collect($main)->each(fn ($name) => $query->where('model', 'not like', $name . '%')));

        $tabs = ['semua' => \Filament\Schemas\Components\Tabs\Tab::make('Semua')->badge(fn () => $base()->count())];
        foreach ($main as $name) {
            $tabs[strtolower($name)] = \Filament\Schemas\Components\Tabs\Tab::make($name)
                ->modifyQueryUsing($series($name))
                ->badge(fn () => $series($name)($base())->count());
        }
        $tabs['lainnya'] = \Filament\Schemas\Components\Tabs\Tab::make('Lainnya')
            ->modifyQueryUsing($other)
            ->badge(fn () => $other($base())->count());

        return $tabs;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali Ke Alat USG')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(UsgUnitResource::getUrl()),
            CreateAction::make()
                ->label('Tambah Model USG')
                ->icon('heroicon-o-plus')
                ->createAnother(true)   // tombol "Simpan & tambah lagi" untuk input cepat
                ->modalWidth('lg'),
        ];
    }
}
