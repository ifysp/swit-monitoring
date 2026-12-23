<?php

namespace App\Services;

// File: app/Services/BackupService.php  (FILE BARU — di app/Services)
// Membuat 1 file ZIP berisi:
//   - database.sql   : seluruh isi database (struktur + data), bisa di-import ulang lewat MySQL Workbench
//   - files/...      : semua file upload (storage/app/public)
// Disimpan di storage/app/private/backups (TIDAK bisa diakses dari browser).

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class BackupService
{
    public const DIR = 'backups';

    protected function disk()
    {
        return Storage::disk('local');
    }

    /** Buat backup baru. Mengembalikan nama file. */
    public function create(): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP "zip" belum aktif.');
        }

        $this->disk()->makeDirectory(self::DIR);

        $name = 'backup-' . now()->format('Y-m-d-His') . '.zip';
        for ($i = 2; $this->disk()->exists(self::DIR . '/' . $name); $i++) {
            $name = 'backup-' . now()->format('Y-m-d-His') . "-{$i}.zip"; // bila dibuat di detik yang sama
        }
        $zipPath = $this->disk()->path(self::DIR . '/' . $name);
        $sqlPath = storage_path('app/backup-temp-' . uniqid() . '.sql');

        try {
            $this->dumpDatabase($sqlPath);

            $zip = new ZipArchive;
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException("Tidak bisa membuat file {$zipPath}");
            }

            $zip->addFile($sqlPath, 'database.sql');

            $publicDir = storage_path('app/public');
            if (is_dir($publicDir)) {
                foreach (File::allFiles($publicDir) as $file) {
                    $zip->addFile($file->getPathname(), 'files/' . str_replace('\\', '/', $file->getRelativePathname()));
                }
            }

            $zip->addFromString('BACA-SAYA.txt', implode("\n", [
                'Backup SWIT Monitoring — ' . now()->format('d/m/Y H:i'),
                '',
                'database.sql : import lewat MySQL Workbench (Server → Data Import → Import from Self-Contained File).',
                'files/       : salin isinya ke folder storage/app/public di project.',
                '',
                'PENTING: password Tricefy terenkripsi dengan APP_KEY. Simpan APP_KEY dari .env server bersama backup ini.',
            ]));

            $zip->close();
        } finally {
            @unlink($sqlPath);
        }

        return $name;
    }

    /** Tulis seluruh database ke file .sql (tanpa butuh program mysqldump). */
    protected function dumpDatabase(string $path): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();
        $handle = fopen($path, 'w');

        fwrite($handle, "-- Backup SWIT Monitoring " . now()->toDateTimeString() . "\n");
        fwrite($handle, "-- Database: " . $connection->getDatabaseName() . " ({$driver})\n\n");

        if ($driver === 'mysql' || $driver === 'mariadb') {
            fwrite($handle, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            $tables = collect($connection->select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"'))
                ->map(fn ($row) => array_values((array) $row)[0]);
        } else {
            // SQLite (dipakai untuk uji)
            $tables = collect($connection->select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"))
                ->pluck('name');
        }

        foreach ($tables as $table) {
            if ($driver === 'mysql' || $driver === 'mariadb') {
                $create = array_values((array) $connection->selectOne("SHOW CREATE TABLE `{$table}`"))[1];
                fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n{$create};\n\n");
            } else {
                $create = $connection->selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table])->sql;
                fwrite($handle, "DROP TABLE IF EXISTS \"{$table}\";\n{$create};\n\n");
            }

            $quoteName = $driver === 'sqlite' ? '"' : '`';
            $rows = $connection->table($table)->cursor();
            $batch = [];

            foreach ($rows as $row) {
                $row = (array) $row;
                $values = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
                $batch[] = '(' . implode(',', $values) . ')';

                if (count($batch) === 200) {
                    $this->writeInsert($handle, $table, array_keys($row), $batch, $quoteName);
                    $batch = [];
                }
            }

            if ($batch) {
                $this->writeInsert($handle, $table, array_keys($row), $batch, $quoteName);
            }

            fwrite($handle, "\n");
        }

        if ($driver === 'mysql' || $driver === 'mariadb') {
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        }

        fclose($handle);
    }

    protected function writeInsert($handle, string $table, array $columns, array $batch, string $q): void
    {
        $cols = implode(',', array_map(fn ($c) => "{$q}{$c}{$q}", $columns));
        fwrite($handle, "INSERT INTO {$q}{$table}{$q} ({$cols}) VALUES\n" . implode(",\n", $batch) . ";\n");
    }

    /** Daftar backup, terbaru dulu. */
    public function list(): Collection
    {
        return collect($this->disk()->files(self::DIR))
            ->filter(fn ($path) => str_ends_with($path, '.zip'))
            ->map(fn ($path) => [
                'name' => basename($path),
                'size' => $this->disk()->size($path),
                'date' => Carbon::createFromTimestamp($this->disk()->lastModified($path))->timezone(config('app.timezone')),
            ])
            ->sortByDesc('date')
            ->values();
    }

    /** Path aman (cegah nama file aneh seperti ../../.env). */
    public function path(string $name): string
    {
        $name = basename($name);

        if (! preg_match('/^backup-[\d-]+\.zip$/', $name) || ! $this->disk()->exists(self::DIR . '/' . $name)) {
            throw new RuntimeException('File backup tidak ditemukan.');
        }

        return self::DIR . '/' . $name;
    }

    public function delete(string $name): void
    {
        $this->disk()->delete($this->path($name));
    }

    /** Hapus backup yang lebih tua dari N hari. Mengembalikan jumlah yang dihapus. */
    public function cleanup(?int $keepDays = null): int
    {
        $keepDays ??= (int) config('swit.backup.keep_days', 14);
        $limit = now()->subDays($keepDays);
        $deleted = 0;

        foreach ($this->list() as $backup) {
            if ($backup['date']->lt($limit)) {
                $this->disk()->delete(self::DIR . '/' . $backup['name']);
                $deleted++;
            }
        }

        return $deleted;
    }
}