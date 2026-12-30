<?php

namespace App\Filament\Resources\Customers\RelationManagers;

// File: app/Filament/Resources/Customers/RelationManagers/ServiceVisitsRelationManager.php  (FILE BARU — R-03)
// Tab "Kunjungan" di detail customer — riwayat troubleshoot / maintenance customer ini.

use App\Filament\Resources\ServiceVisits\ServiceVisitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ServiceVisitsRelationManager extends RelationManager
{
    protected static string $relationship = 'serviceVisits';

    protected static ?string $title = 'Kunjungan';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(ServiceVisitResource::formFields(withCustomer: false));
    }

    public function table(Table $table): Table
    {
        return ServiceVisitResource::decorateTable($table)
            ->modifyQueryUsing(fn (Builder $query) => $query->with('room')->withoutGlobalScopes([\Illuminate\Database\Eloquent\SoftDeletingScope::class]))
            ->defaultSort('visited_at', 'desc')
            ->columns(ServiceVisitResource::tableColumns(withCustomer: false))
            ->filters(ServiceVisitResource::tableFilters())
            ->headerActions([
                CreateAction::make()->label('Catat Kunjungan')->modalHeading('Catat Kunjungan')->icon('heroicon-o-plus')->slideOver()->modalWidth('2xl'),
            ])
            ->recordActions(ServiceVisitResource::tableActions())
            ->emptyStateHeading('Belum Ada Catatan Kunjungan');
    }
}
