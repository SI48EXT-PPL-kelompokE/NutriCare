<?php

$kapsulBiru = '100.000 IU (kapsul biru)';
$kapsulMerah = '200.000 IU (kapsul merah)';

return [
    'jenis' => [
        [
            'nama' => 'Vitamin A',
            'keterangan' => 'Vitamin A',
            'contoh_dosis' => [
                $kapsulBiru,
                $kapsulMerah,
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

    // Aturan program perlu dikonfirmasi bidan dan dapat berubah.
    'aturan' => [
        'Vitamin A' => [
            'nama_program' => 'Bulan Vitamin A',
            'bulan_pemberian' => [2, 8],
            'usia_min_bulan' => 6,
            'usia_maks_bulan' => 59,
            'kapsul' => [
                $kapsulBiru => [
                    'label' => 'Kapsul biru (100.000 IU)',
                    'kelompok_usia' => 'bayi',
                    'usia_min_bulan' => 6,
                    'usia_maks_bulan' => 11,
                ],
                $kapsulMerah => [
                    'label' => 'Kapsul merah (200.000 IU)',
                    'kelompok_usia' => 'anak',
                    'usia_min_bulan' => 12,
                    'usia_maks_bulan' => 59,
                ],
            ],
        ],
        // Tambahkan aturan setelah interval dan usia dikonfirmasi bidan.
        'Tablet Fe' => null,
        'Obat Cacing' => null,
    ],
];
