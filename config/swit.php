<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi khusus aplikasi SWIT Monitoring
|--------------------------------------------------------------------------
| File: config/swit.php  (GANTI SELURUH ISI — versi T-18)
*/

return [

    // Hanya email di daftar ini yang boleh login ke panel admin.
    // Isi di .env, pisahkan dengan koma:
    // ADMIN_EMAILS=admin1@perusahaan.com,admin2@perusahaan.com
    'admin_emails' => array_filter(array_map(
        'trim',
        explode(',', (string) env('ADMIN_EMAILS', ''))
    )),


    /*
    |--------------------------------------------------------------------------
    | Pengingat (T-16)
    |--------------------------------------------------------------------------
    | Angka = berapa hari SEBELUM tanggal. 0 = tepat di hari itu.
    */
    'reminders' => [
        // Termin penagihan: H-7, H-1, hari H
        'payment_days_before' => [7, 1, 0],
        // Termin terlambat: diingatkan lagi setiap N hari
        'payment_overdue_every' => 7,

        // Kontrak Tricefy berakhir: H-60, H-30, H-7, hari H
        'tricefy_days_before' => [60, 30, 7, 0],

        // Lisensi ViewPoint sementara: diingatkan tiap N hari sejak dipasang
        'temp_license_every' => 30,

        // Jam kirim harian (zona waktu aplikasi)
        'send_at' => env('REMINDER_SEND_AT', '07:00'),

        // Kirim juga lewat email (true/false)
        'mail' => env('REMINDER_MAIL', true),
    ],


    /*
    |--------------------------------------------------------------------------
    | Backup (T-18)
    |--------------------------------------------------------------------------
    */
    'backup' => [
        // Simpan backup berapa hari (yang lebih lama dihapus otomatis)
        'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),
        // Jam backup harian (zona waktu aplikasi)
        'run_at' => env('BACKUP_RUN_AT', '02:00'),
    ],

];