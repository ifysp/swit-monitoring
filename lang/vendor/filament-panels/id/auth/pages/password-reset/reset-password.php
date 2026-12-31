<?php

// Teks halaman Atur Ulang Kata Sandi (menimpa bawaan Filament, Title Case).

return [
    'title' => 'Atur Ulang Kata Sandi',
    'heading' => 'Atur Ulang Kata Sandi',
    'form' => [
        'email' => ['label' => 'Alamat Email'],
        'password' => ['label' => 'Kata Sandi Baru', 'validation_attribute' => 'kata sandi'],
        'password_confirmation' => ['label' => 'Ulangi Kata Sandi Baru'],
        'actions' => ['reset' => ['label' => 'Simpan Kata Sandi Baru']],
    ],
    'notifications' => [
        'throttled' => [
            'title' => 'Terlalu Banyak Percobaan',
            'body' => 'Coba lagi dalam :seconds detik.',
        ],
    ],
];
