<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi khusus aplikasi SWIT Monitoring
|--------------------------------------------------------------------------
| File: config/swit.php
*/

return [

    // Hanya email di daftar ini yang boleh login ke panel admin.
    // Isi di .env, pisahkan dengan koma:
    // ADMIN_EMAILS=admin1@perusahaan.com,admin2@perusahaan.com
    'admin_emails' => array_filter(array_map(
        'trim',
        explode(',', (string) env('ADMIN_EMAILS', ''))
    )),

];
