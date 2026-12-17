<?php

// File: routes/console.php  (GANTI SELURUH ISI — versi T-16)

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat harian SWIT (termin jatuh tempo, kontrak Tricefy, lisensi sementara)
Schedule::command('swit:reminders')
    ->dailyAt(config('swit.reminders.send_at', '07:00'))
    ->timezone(config('app.timezone', 'Asia/Jakarta'))
    ->withoutOverlapping();