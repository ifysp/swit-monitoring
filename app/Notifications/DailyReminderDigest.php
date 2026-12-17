<?php

namespace App\Notifications;

// File: app/Notifications/DailyReminderDigest.php  (FILE BARU — buat folder app/Notifications)
// Email ringkasan pengingat harian (1 email berisi semua pengingat hari itu).

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class DailyReminderDigest extends Notification
{
    use Queueable;

    /**
     * @param  Collection<int, array{type: string, level: string, title: string, body: string, url: ?string}>  $items
     */
    public function __construct(public Collection $items)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $icon = fn (string $level) => match ($level) {
            'danger' => '🔴',
            'warning' => '🟡',
            default => '🔵',
        };

        $mail = (new MailMessage)
            ->subject('[SWIT] ' . $this->items->count() . ' pengingat hari ini — ' . now()->locale('id')->translatedFormat('j F Y'))
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line('Berikut pengingat dari SWIT Monitoring hari ini:');

        foreach ($this->items->groupBy('type') as $type => $group) {
            $mail->line("**{$type}**");

            foreach ($group as $item) {
                $line = $icon($item['level']) . ' ' . $item['title'] . ' — ' . $item['body'];
                $mail->line($item['url'] ? "{$line} ([buka]({$item['url']}))" : $line);
            }
        }

        return $mail
            ->action('Buka dasbor', url(config('app.url') . '/admin'))
            ->salutation('— SWIT Monitoring');
    }
}