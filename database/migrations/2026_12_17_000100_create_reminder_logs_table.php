<?php

// File: database/migrations/2026_12_17_000100_create_reminder_logs_table.php  (FILE BARU)
// Catatan pengingat yang sudah dikirim, agar pengingat yang sama tidak dikirim berulang kali.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();   // contoh: term:12:h7, tricefy:5:h30, license:3:d60
            $table->string('title');
            $table->timestamp('sent_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_logs');
    }
};