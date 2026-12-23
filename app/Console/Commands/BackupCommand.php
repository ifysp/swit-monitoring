<?php

namespace App\Console\Commands;

// File: app/Console/Commands/BackupCommand.php  (FILE BARU)
// Perintah: php artisan swit:backup
// Dijadwalkan otomatis setiap hari jam 02:00 (routes/console.php).

use App\Services\BackupService;
use Illuminate\Console\Command;
use Throwable;

class BackupCommand extends Command
{
    protected $signature = 'swit:backup';

    protected $description = 'Backup database + file upload ke storage/app/private/backups, hapus backup lama';

    public function handle(BackupService $backup): int
    {
        try {
            $name = $backup->create();
            $this->info("Backup dibuat: {$name}");

            $deleted = $backup->cleanup();
            if ($deleted) {
                $this->info("{$deleted} backup lama dihapus (lebih dari " . config('swit.backup.keep_days') . ' hari).');
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->error('Backup gagal: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}