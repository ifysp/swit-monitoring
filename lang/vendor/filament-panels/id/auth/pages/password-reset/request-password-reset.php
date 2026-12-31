<?php

// Teks halaman Lupa Kata Sandi (menimpa bawaan Filament, Title Case).

return [
    'title' => 'Lupa Kata Sandi',
    'heading' => 'Lupa Kata Sandi?',
    'actions' => [
        'login' => ['label' => 'Kembali Ke Halaman Masuk'],
    ],
    'form' => [
        'email' => ['label' => 'Alamat Email'],
        'actions' => ['request' => ['label' => 'Kirim Link Reset']],
    ],
    'notifications' => [
        'sent' => [
            'body' => 'Jika email terdaftar, link untuk mengatur ulang kata sandi sudah dikirim. Cek juga folder spam.',
        ],
        'throttled' => [
            'title' => 'Terlalu Banyak Percobaan',
            'body' => 'Coba lagi dalam :seconds detik.',
        ],
    ],
];
