<?php

// File: database/migrations/2026_12_23_000100_revise_workstations_pc_tracking.php  (FILE BARU — R-01)
// Revisi PC: spesifikasi disimpan langsung di setiap PC (master "Spesifikasi PC" dihapus),
// ditambah kepemilikan, data pembelian, penyerahan, dan daftar drive (C/D/E).
// Data spesifikasi lama otomatis dipindahkan ke setiap PC sebelum tabel pc_specs dihapus.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Kolom baru di workstations
        Schema::table('workstations', function (Blueprint $table) {
            $table->string('ownership', 20)->default('stok_swit')->after('id');
            $table->string('asset_code', 20)->nullable()->unique()->after('ownership');

            $table->string('processor', 150)->nullable();
            $table->string('motherboard', 150)->nullable();
            $table->string('gpu', 150)->nullable();
            $table->string('ram', 100)->nullable();
            $table->string('monitor', 150)->nullable();
            $table->string('os', 100)->nullable();

            $table->string('vendor', 150)->nullable();
            $table->date('purchase_date')->nullable();
            $table->string('purchase_invoice', 100)->nullable();
            $table->unsignedBigInteger('purchase_price')->nullable();
            $table->date('warranty_until')->nullable();

            $table->date('handed_over_at')->nullable();
            $table->foreignId('handed_over_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();

            $table->index('ownership');
        });

        // hostname boleh kosong (PC stok baru biasanya belum diberi nama)
        Schema::table('workstations', function (Blueprint $table) {
            $table->string('hostname', 100)->nullable()->change();
        });

        // 2) Drive / storage per PC
        Schema::create('workstation_drives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workstation_id')->constrained()->cascadeOnDelete();
            $table->string('letter', 5);        // C, D, E
            $table->string('capacity', 30);     // 256 GB, 1 TB
            $table->string('type', 10)->nullable(); // SSD, NVMe, HDD
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // 3) Instalasi: PC SWIT yang diserahkan (bisa berbeda dari PC tempat ViewPoint diinstal)
        Schema::table('installations', function (Blueprint $table) {
            $table->foreignId('delivered_workstation_id')->nullable()->after('workstation_id')
                ->constrained('workstations')->nullOnDelete();
        });

        // 4) Pindahkan data spesifikasi lama ke setiap PC
        if (Schema::hasTable('pc_specs') && Schema::hasColumn('workstations', 'pc_spec_id')) {
            $specs = DB::table('pc_specs')->get()->keyBy('id');
            $n = 0;

            foreach (DB::table('workstations')->orderBy('id')->get() as $pc) {
                $spec = $specs[$pc->pc_spec_id] ?? null;
                $fromSwit = ($spec?->source ?? 'paket_viewpoint') === 'paket_viewpoint';
                $ownership = ! $fromSwit ? 'milik_rs' : ($pc->room_id ? 'diserahkan' : 'stok_swit');

                DB::table('workstations')->where('id', $pc->id)->update([
                    'ownership' => $ownership,
                    'asset_code' => $fromSwit ? sprintf('PC-%04d', ++$n) : null,
                    'processor' => $spec?->cpu,
                    'gpu' => $spec?->vga,
                    'ram' => $spec?->ram,
                    'os' => $spec?->os,
                ]);

                if ($spec?->storage) {
                    DB::table('workstation_drives')->insert([
                        'workstation_id' => $pc->id,
                        'letter' => 'C',
                        'capacity' => $spec->storage,
                        'sort' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            Schema::table('workstations', function (Blueprint $table) {
                $table->dropConstrainedForeignId('pc_spec_id');
            });

            Schema::dropIfExists('pc_specs');
        }
    }

    public function down(): void
    {
        // Revisi struktur ini tidak dikembalikan otomatis. Pulihkan dari backup bila perlu.
    }
};
