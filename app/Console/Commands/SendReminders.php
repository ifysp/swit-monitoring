<?php

namespace App\Console\Commands;

// File: app/Console/Commands/SendReminders.php  (GANTI SELURUH ISI — versi perbaikan 17/12: lonceng tanpa antrean)
// Perintah: php artisan swit:reminders
//   --dry-run   hanya tampilkan, tidak mengirim & tidak mencatat
// Dijadwalkan otomatis setiap hari (lihat routes/console.php).

use App\Models\ReminderLog;
use App\Models\User;
use App\Notifications\DailyReminderDigest;
use App\Services\ReminderCollector;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Throwable;

class SendReminders extends Command
{
    protected $signature = 'swit:reminders {--dry-run : Tampilkan saja tanpa mengirim}';

    protected $description = 'Kirim pengingat termin jatuh tempo, kontrak Tricefy, dan lisensi ViewPoint sementara';

    public function handle(): int
    {
        $items = (new ReminderCollector)->collect();

        if ($items->isEmpty()) {
            $this->info('Tidak ada pengingat hari ini.');

            return self::SUCCESS;
        }

        $this->table(
            ['Jenis', 'Judul', 'Keterangan'],
            $items->map(fn (array $item) => [$item['type'], $item['title'], $item['body']])->all(),
        );

        if ($this->option('dry-run')) {
            $this->warn('Dry-run: tidak ada yang dikirim.');

            return self::SUCCESS;
        }

        $admins = User::query()
            ->get()
            ->filter(fn (User $user) => in_array(
                strtolower($user->email),
                array_map('strtolower', config('swit.admin_emails', [])),
                true,
            ));

        if ($admins->isEmpty()) {
            $this->error('Tidak ada admin. Cek ADMIN_EMAILS di .env.');

            return self::FAILURE;
        }

        // 1) Notifikasi lonceng di aplikasi (per item)
        foreach ($items as $item) {
            $notification = FilamentNotification::make()
                ->title($item['title'])
                ->body($item['body'])
                ->status($item['level'] === 'danger' ? 'danger' : ($item['level'] === 'warning' ? 'warning' : 'info'));

            if ($item['url']) {
                $notification->actions([
                    Action::make('open')->label('Buka')->url($item['url'])->markAsRead(),
                ]);
            }

            // notifyNow = langsung simpan ke tabel notifications (tidak lewat antrean/queue),
            // karena notifikasi database Filament secara bawaan masuk antrean.
            foreach ($admins as $admin) {
                $admin->notifyNow($notification->toDatabase());
            }
        }

        // 2) Email ringkasan (1 email per admin)
        if (config('swit.reminders.mail')) {
            try {
                Notification::sendNow($admins, new DailyReminderDigest($items));
                $this->info('Email ringkasan terkirim ke: ' . $admins->pluck('email')->implode(', '));
            } catch (Throwable $e) {
                // email gagal tidak boleh menggagalkan notifikasi lonceng
                $this->error('Email gagal dikirim: ' . $e->getMessage());
                report($e);
            }
        }

        // 3) Catat agar tidak dikirim ulang
        foreach ($items as $item) {
            ReminderLog::firstOrCreate(
                ['key' => $item['key']],
                ['title' => $item['title'], 'sent_at' => now()],
            );
        }

        $this->info($items->count() . ' pengingat dikirim ke ' . $admins->count() . ' admin.');

        return self::SUCCESS;
    }
}