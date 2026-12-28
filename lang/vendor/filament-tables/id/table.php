<?php

// File: lang/vendor/filament-tables/id/table.php  (FILE BARU — UI-03)
// Mengganti sebagian teks bawaan Filament (tabel & filter) agar lebih jelas. Kunci lain tetap memakai bawaan.

return [

    'column_manager' => [
        'actions' => [
            'reset' => [
                'label' => 'Reset',
            ],
        ],
    ],

    'filters' => [

        'actions' => [
            'apply' => [
                'label' => 'Terapkan Filter',
            ],
            'remove_all' => [
                'label' => 'Hapus Semua Filter',
                'tooltip' => 'Hapus Semua Filter',
            ],
            'reset' => [
                'label' => 'Reset',
            ],
        ],

        'trashed' => [
            'label' => 'Data Terhapus',
            'without_trashed' => 'Sembunyikan Data Terhapus',
            'with_trashed' => 'Tampilkan Semua (Termasuk Yang Terhapus)',
            'only_trashed' => 'Hanya Tampilkan Data Terhapus',
        ],

    ],

];
