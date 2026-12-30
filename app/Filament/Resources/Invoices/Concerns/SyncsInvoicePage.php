<?php

namespace App\Filament\Resources\Invoices\Concerns;

// Detail invoice auto-refresh: setiap aksi di tab (Instalasi, Berita Acara, Tukar Faktur, Penagihan)
// mengirim event "invoice-updated" → halaman (tahapan, badge tab) & semua tab ikut diperbarui tanpa refresh manual.

use Filament\Actions\Action;
use Livewire\Attributes\On;

trait SyncsInvoicePage
{
    protected function afterActionCalled(Action $action): void
    {
        $this->dispatch('invoice-updated');
    }

    #[On('invoice-updated')]
    public function syncInvoice(): void
    {
        $record = method_exists($this, 'getOwnerRecord') ? $this->getOwnerRecord() : $this->getRecord();
        $record->refresh();
        $record->unsetRelations();
    }
}
