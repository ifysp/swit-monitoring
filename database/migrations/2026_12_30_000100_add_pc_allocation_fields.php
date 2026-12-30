<?php

// Alokasi PC: jenis perangkat (Desktop / AIO / Laptop) & alasan RS memakai PC sendiri (kondisi C).

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workstations', function (Blueprint $table) {
            $table->string('device_type', 20)->nullable()->after('ownership');
        });

        Schema::table('installations', function (Blueprint $table) {
            $table->string('swap_reason', 30)->nullable()->after('delivered_workstation_id');
            $table->string('swap_reason_note', 255)->nullable()->after('swap_reason');
        });
    }

    public function down(): void
    {
        Schema::table('installations', function (Blueprint $table) {
            $table->dropColumn(['swap_reason', 'swap_reason_note']);
        });

        Schema::table('workstations', function (Blueprint $table) {
            $table->dropColumn('device_type');
        });
    }
};
