<?php

namespace App\Filament\Resources\Customers\Pages;

// File: app/Filament/Resources/Customers/Pages/CreateCustomer.php  (FILE BARU)

use App\Filament\Resources\Customers\CustomerResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCustomer extends CreateRecord
{
    protected static string $resource = CustomerResource::class;

    /** Setelah simpan, langsung ke halaman detail agar bisa menambah ruangan. */
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Customer tersimpan. Silakan tambahkan ruangan.';
    }
}