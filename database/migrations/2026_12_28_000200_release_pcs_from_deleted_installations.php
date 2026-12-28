<?php

// Sekali jalan: PC yang masih "nyangkut" dari instalasi/invoice yang sudah dihapus dilepas.
// PC yang hanya dipakai instalasi itu ikut terhapus (bisa dipulihkan dari Data Terhapus).

use App\Models\Installation;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Installation::onlyTrashed()
            ->where(fn ($query) => $query->whereNotNull('workstation_id')->orWhereNotNull('delivered_workstation_id'))
            ->get()
            ->each(fn (Installation $installation) => $installation->releaseWorkstations());
    }

    public function down(): void
    {
        //
    }
};
