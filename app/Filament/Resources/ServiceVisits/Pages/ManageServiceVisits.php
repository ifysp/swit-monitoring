<?php

namespace App\Filament\Resources\ServiceVisits\Pages;

// File: app/Filament/Resources/ServiceVisits/Pages/ManageServiceVisits.php  (FILE BARU — R-03)

use App\Filament\Resources\ServiceVisits\ServiceVisitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageServiceVisits extends ManageRecords
{
    protected static string $resource = ServiceVisitResource::class;


    /** Tab cepat: Semua / Belum Selesai / Troubleshoot / Maintenance / Lainnya. */
    public function getTabs(): array
    {
        $base = fn () => \App\Models\ServiceVisit::query();
        $open = [\App\Enums\VisitResult::FollowUp->value, \App\Enums\VisitResult::Pending->value];
        $other = [\App\Enums\VisitType::Pendataan->value, \App\Enums\VisitType::Training->value, \App\Enums\VisitType::Lainnya->value];

        return [
            'semua' => \Filament\Schemas\Components\Tabs\Tab::make('Semua')
                ->badge(fn () => $base()->count()),
            'belum' => \Filament\Schemas\Components\Tabs\Tab::make('Belum Selesai')
                ->modifyQueryUsing(fn ($query) => $query->whereIn('result', $open))
                ->badge(fn () => $base()->whereIn('result', $open)->count() ?: null)
                ->badgeColor('danger'),
            'troubleshoot' => \Filament\Schemas\Components\Tabs\Tab::make('Troubleshoot')
                ->modifyQueryUsing(fn ($query) => $query->where('type', \App\Enums\VisitType::Troubleshoot->value))
                ->badge(fn () => $base()->where('type', \App\Enums\VisitType::Troubleshoot->value)->count()),
            'maintenance' => \Filament\Schemas\Components\Tabs\Tab::make('Maintenance')
                ->modifyQueryUsing(fn ($query) => $query->where('type', \App\Enums\VisitType::Maintenance->value))
                ->badge(fn () => $base()->where('type', \App\Enums\VisitType::Maintenance->value)->count()),
            'lainnya' => \Filament\Schemas\Components\Tabs\Tab::make('Lainnya')
                ->modifyQueryUsing(fn ($query) => $query->whereIn('type', $other))
                ->badge(fn () => $base()->whereIn('type', $other)->count()),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Catat Kunjungan')
                ->modalHeading('Catat Kunjungan')
                ->slideOver()
                ->icon('heroicon-o-plus')
                ->modalWidth('2xl'),
        ];
    }
}
