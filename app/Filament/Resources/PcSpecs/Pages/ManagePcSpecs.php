<?php

namespace App\Filament\Resources\PcSpecs\Pages;

// File: app/Filament/Resources/PcSpecs/Pages/ManagePcSpecs.php  (FILE BARU)

use App\Enums\PcSource;
use App\Filament\Resources\PcSpecs\PcSpecResource;
use App\Models\PcSpec;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManagePcSpecs extends ManageRecords
{
    protected static string $resource = PcSpecResource::class;

    protected ?string $subheading = 'Template spesifikasi PC. Saat mencatat PC di ruangan, cukup pilih template lalu isi hostname/SN.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah spesifikasi PC')
                ->icon('heroicon-o-plus')
                ->modalWidth('3xl'),
        ];
    }

    /** Tab cepat di atas tabel: Semua / Paket ViewPoint / Milik RS. */
    public function getTabs(): array
    {
        $tabs = [
            'semua' => Tab::make('Semua')
                ->badge(PcSpec::count()),
        ];

        foreach (PcSource::cases() as $source) {
            $tabs[$source->value] = Tab::make($source->getLabel())
                ->badge(PcSpec::where('source', $source->value)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('source', $source->value));
        }

        return $tabs;
    }
}