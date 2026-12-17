<?php

// File: database/migrations/2026_12_17_000200_create_activity_logs_table.php  (FILE BARU)
// Log aktivitas: siapa mengubah apa, kapan, dan apa saja yang berubah.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // null = sistem (mis. jadwal otomatis)
            $table->string('event', 20);              // created | updated | deleted | restored | force_deleted
            $table->string('subject_type');           // App\Models\Invoice, dll.
            $table->unsignedBigInteger('subject_id');
            $table->string('subject_label')->nullable(); // contoh: "INV-0001"
            $table->json('changes')->nullable();      // {"kolom": {"old": .., "new": ..}}
            $table->timestamp('created_at')->useCurrent();

            $table->index(['subject_type', 'subject_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};