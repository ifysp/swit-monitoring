<?php

namespace App\Filament\Pages;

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

    protected function getViewData(): array
    {
        $backups = app(BackupService::class)->list();
        $latest = $backups->first();

        return [
            'backups' => $backups,
            'latest' => $latest,
            'isFresh' => $latest && $latest['date']->gt(now()->subHours(36)),
            'runAt' => config('swit.backup.run_at', '02:00'),
            'keepDays' => (int) config('swit.backup.keep_days', 14),
            'totalSize' => (int) $backups->sum('size'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createBackup')
                ->label('Buat Backup Sekarang')
                ->icon(Heroicon::OutlinedPlus)
                ->requiresConfirmation()
                ->modalHeading('Buat Backup Sekarang?')
                ->modalDescription(null)
                ->modalSubmitActionLabel('Buat Backup')
                ->action(function (BackupService $backup): void {
                    try {
                        $name = $backup->create();
                        Notification::make()->title("Backup Dibuat")->body($name)->success()->send();
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()->title('Backup Gagal')->body($e->getMessage())->danger()->persistent()->send();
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

    public function deleteBackupAction(): Action
    {
        return Action::make('deleteBackup')
            ->label('Hapus')
            ->icon(Heroicon::OutlinedTrash)
            ->iconButton()
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Hapus Backup?')
            ->modalDescription(fn (array $arguments) => $arguments['name'] ?? null)
            ->modalSubmitActionLabel('Hapus')
            ->action(function (array $arguments): void {
                try {
                    app(BackupService::class)->delete($arguments['name'] ?? '');
                    Notification::make()->title('Backup Dihapus')->body($arguments['name'] ?? null)->success()->send();
                } catch (Throwable $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }
}