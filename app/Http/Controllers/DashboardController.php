<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman frontend Dashboard KPI & Grafik (KF-53).
     * Data masih menggunakan nilai pratinjau statis sebelum agregasi backend disambungkan.
     */
    public function index(Request $request): View
    {
        $periodOptions = [
            '2026-10' => 'Bulan Ini (Okt 2026)',
            '2026-09' => 'September 2026',
            '2026-08' => 'Agustus 2026',
        ];

        $selectedPeriod = $request->query('periode', '2026-10');
        if (! array_key_exists($selectedPeriod, $periodOptions)) {
            $selectedPeriod = '2026-10';
        }

        $periodLabels = [
            '2026-10' => 'Oktober 2026',
            '2026-09' => 'September 2026',
            '2026-08' => 'Agustus 2026',
        ];

        $kpi = [
            'total_balita' => 1248,
            'balita_baru_bulan_ini' => 14,
            'perhatian_khusus' => 42,
            'perhatian_persen' => 3.4,
            'kehadiran_persen' => 88.5,
            'target_spm_persen' => 85.0,
            'posyandu_aktif' => 24,
            'stok_pmt_paket' => 350,
            'stok_pmt_hari' => 12,
        ];

        $trendChart = [
            'labels' => ['Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt 2026'],
            'datasets' => [
                [
                    'label' => 'Gizi Baik',
                    'color' => '#0f766e',
                    'data' => [85.2, 86.1, 86.8, 87.4, 88.0, 88.6],
                ],
                [
                    'label' => 'Berisiko',
                    'color' => '#64748b',
                    'data' => [9.6, 9.1, 8.8, 8.5, 8.3, 8.0],
                ],
                [
                    'label' => 'Stunting',
                    'color' => '#9a3412',
                    'data' => [5.2, 4.8, 4.4, 4.1, 3.7, 3.4],
                ],
            ],
            'summary_text' => 'Tren Positif: Penurunan stunting 1.8% dalam 6 bulan',
        ];

        $distribution = [
            'total' => 1248,
            'who_target' => '< 20%',
            'who_status' => 'Kategori Aman',
            'chart' => [
                'labels' => ['Gizi Baik / Normal', 'Berisiko Gizi Kurang', 'Stunting / Gizi Buruk'],
                'values' => [1106, 100, 42],
                'colors' => ['#0d9488', '#64748b', '#ea580c'],
            ],
            'items' => [
                ['label' => 'Gizi Baik / Normal', 'count' => 1106, 'percent' => 88.6, 'dot' => 'bg-teal-600', 'text' => 'text-slate-900'],
                ['label' => 'Berisiko Gizi Kurang', 'count' => 100, 'percent' => 8.0, 'dot' => 'bg-slate-500', 'text' => 'text-slate-900'],
                ['label' => 'Stunting / Gizi Buruk', 'count' => 42, 'percent' => 3.4, 'dot' => 'bg-orange-600', 'text' => 'text-orange-600'],
            ],
        ];

        $followUpCases = [
            [
                'nama' => 'Ahmad Rizky Pratama',
                'nik' => '3273010908240002',
                'usia' => '14 Bulan',
                'status' => 'Stunting',
                'status_tone' => 'danger',
                'posyandu' => 'Posyandu Melati I (RW 04)',
                'tindak_lanjut' => 'Pemberian PMT Pemulihan Tahap 2 & Kunjungan Nakes',
            ],
            [
                'nama' => 'Aisyah Putri Rahayu',
                'nik' => '3273012104230005',
                'usia' => '28 Bulan',
                'status' => 'Risiko Gizi Kurang',
                'status_tone' => 'warning',
                'posyandu' => 'Posyandu Anggrek II (RW 07)',
                'tindak_lanjut' => 'Konseling Gizi Ibu & Evaluasi Diet 14 Hari',
            ],
        ];

        return view('dashboard.index', [
            'periodOptions' => $periodOptions,
            'selectedPeriod' => $selectedPeriod,
            'activePeriodLabel' => $periodLabels[$selectedPeriod],
            'kpi' => $kpi,
            'trendChart' => $trendChart,
            'distribution' => $distribution,
            'followUpCases' => $followUpCases,
        ]);
    }
}
