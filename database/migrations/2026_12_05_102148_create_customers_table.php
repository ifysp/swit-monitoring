<?php

// File: database/migrations/2026_12_05_000200_create_customers_table.php  (FILE BARU)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);                 // RSUD Pasar Rebo
            $table->string('type', 30);                  // App\Enums\CustomerType
            $table->string('city', 100)->nullable();     // Jakarta Timur
            $table->string('province', 100)->nullable();
            $table->text('address')->nullable();

            // PIC utama (kontak RS)
            $table->string('pic_name', 150)->nullable();
            $table->string('pic_phone', 30)->nullable();
            $table->string('pic_email', 150)->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};