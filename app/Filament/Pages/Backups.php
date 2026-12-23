<?php

namespace App\Filament\Pages;

// File: app/Filament/Pages/Backups.php  (FILE BARU — di app/Filament/Pages)
// Menu "Backup": daftar file backup, unduh, hapus, buat backup sekarang.

use App\Services\BackupService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Throwable;
use UnitEnum;

class Backups extends Page
{
    protected string $view = 'filament.pages.backups';

    protected static ?string $slug = 'backup';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;
    protected static string|UnitEnum|null $navigationGroup = 'Lainnya';
    protected static ?string $navigationLabel = 'Backup';
    protected static ?string $title = 'Backup';
    protected static ?int $navigationSort = 4;

    public function getSubheading(): ?string
    {
        return 'Backup otomatis setiap hari jam ' . config('swit.backup.run_at', '02:00')
            . ', disimpan ' . config('swit.backup.keep_days', 14) . ' hari. Unduh secara berkala dan simpan di luar server.';
    }

    protected function getViewData(): array
    {
        return [
            'backups' => app(BackupService::class)->list(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createBackup')
                ->label('Buat backup sekarang')
                ->icon(Heroicon::OutlinedPlus)
                ->requiresConfirmation()
                ->modalDescription('Proses bisa memakan beberapa detik tergantung jumlah file upload.')
                ->action(function (BackupService $backup): void {
                    try {
                        $name = $backup->create();
                        Notification::make()->title("Backup dibuat: {$name}")->success()->send();
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()->title('Backup gagal')->body($e->getMessage())->danger()->persistent()->send();
                    }
                }),
        ];
    }

    public function download(string $name)
    {
        try {
            return Storage::disk('local')->download(app(BackupService::class)->path($name));
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function deleteBackup(string $name): void
    {
        try {
            app(BackupService::class)->delete($name);
            Notification::make()->title("{$name} dihapus.")->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }
}