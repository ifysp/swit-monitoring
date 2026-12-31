<?php

// Teks halaman Masuk (menimpa bawaan Filament, Title Case).

return [
    'title' => 'Masuk',
    'heading' => 'Masuk Ke Akun Anda',
    'actions' => [
        'register' => ['before' => 'Atau', 'label' => 'Buat Akun Baru'],
        'request_password_reset' => ['label' => 'Lupa Kata Sandi?'],
    ],
    'form' => [
        'email' => ['label' => 'Alamat Email'],
        'password' => ['label' => 'Kata Sandi'],
        'remember' => ['label' => 'Ingat Saya'],
        'actions' => ['authenticate' => ['label' => 'Masuk']],
    ],
    'multi_factor' => [
        'heading' => 'Verifikasi Identitas Anda',
        'subheading' => 'Untuk melanjutkan, verifikasi identitas Anda terlebih dahulu.',
        'form' => [
            'provider' => ['label' => 'Pilih Cara Verifikasi'],
            'actions' => ['authenticate' => ['label' => 'Konfirmasi']],
        ],
    ],
    'messages' => [
        'failed' => 'Email atau kata sandi salah.',
    ],
    'notifications' => [
        'throttled' => [
            'title' => 'Terlalu Banyak Percobaan',
            'body' => 'Coba lagi dalam :seconds detik.',
        ],
    ],
];
