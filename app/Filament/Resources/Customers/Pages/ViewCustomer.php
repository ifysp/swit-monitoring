<?php

namespace App\Filament\Resources\Customers\Pages;

// File: app/Filament/Resources/Customers/Pages/ViewCustomer.php  (FILE BARU)

use App\Filament\Resources\Customers\CustomerResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    public function getTitle(): string|Htmlable
    {
        return $this->getRecord()->name;
    }

    public function getSubheading(): ?string
    {
        $r = $this->getRecord();

        return collect([$r->type?->getLabel(), $r->city])->filter()->implode(' · ');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Ubah')->icon('heroicon-o-pencil-square'),
        ];
    }
}