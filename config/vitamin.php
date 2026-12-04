<?php

return [
    // Jenis dapat ditambah di sini; aturan interval dan usia ada di KF-22.
    'jenis' => [
        [
            'nama' => 'Vitamin A',
            'keterangan' => 'Vitamin A',
            // Pilihan cepat hanya pintasan input, bukan anjuran dosis; kecocokan usia ada di KF-22.
            'contoh_dosis' => [
                '100.000 IU (kapsul biru)',
                '200.000 IU (kapsul merah)',
            ],
        ],
        [
            'nama' => 'Tablet Fe',
            'keterangan' => 'Tablet Fe',
        ],
        [
            'nama' => 'Obat Cacing',
            'keterangan' => 'Obat Cacing',
        ],
    ],
];
