<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DashboardReportExport implements WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $summary
     */
    public function __construct(
        private readonly array $summary
    ) {}

    public function sheets(): array
    {
        return [
            $this->buildKpiAndDistributionSheet(),
            $this->buildTrendSheet(),
            $this->buildFollowUpCasesSheet(),
        ];
    }

    private function buildKpiAndDistributionSheet(): DashboardArraySheet
    {
        $kpi = $this->summary['kpi'];
        $distribution = $this->summary['distribution'];

        $rows = [
            ['Periode Aktif', (string) ($this->summary['activePeriodLabel'] ?? '-'), 'Laporan Monitoring Gizi NutriCare'],
            ['Dicetak Oleh', (string) ($this->summary['generatedBy'] ?? 'Admin Puskesmas'), $this->summary['generatedAt']->format('d M Y, H:i') . ' WIB'],
            ['', '', ''],
            ['Balita Terdaftar', (string) number_format($kpi['total_balita'], 0, ',', '.'), '+' . $kpi['balita_baru_bulan_ini'] . ' balita baru bulan ini'],
            ['Perlu Perhatian Khusus', (string) $kpi['perhatian_khusus'], number_format($kpi['perhatian_persen'], 1) . '% balita terpantau'],
            ['Kehadiran Posyandu', number_format($kpi['kehadiran_persen'], 1) . '%', 'Target SPM: ' . number_format($kpi['target_spm_persen'], 1) . '% | ' . $kpi['presensi_catatan']],
            ['Ketersediaan Stok PMT', $kpi['stok_pmt_paket'] . ' paket', $kpi['stok_pmt_badge'] . ' | ' . $kpi['stok_pmt_keterangan']],
            ['', '', ''],
            ['DISTRIBUSI STATUS GIZI (WHO)', 'Jumlah Balita', 'Persentase'],
        ];

        foreach ($distribution['items'] as $item) {
            $rows[] = [
                $item['label'],
                (string) $item['count'],
                number_format($item['percent'], 1) . '%',
            ];
        }

        $rows[] = ['Total Terpantau', (string) $distribution['total'], '100.0%'];
        $rows[] = ['Evaluasi Target WHO (' . $distribution['who_target'] . ')', '', $distribution['who_status']];

        return new DashboardArraySheet(
            'Ringkasan KPI & Distribusi',
            ['Indikator / Kategori', 'Nilai', 'Keterangan / Proporsi'],
            $rows
        );
    }

    private function buildTrendSheet(): DashboardArraySheet
    {
        $trend = $this->summary['trendChart'];
        $rows = [];

        foreach ($trend['labels'] as $idx => $label) {
            $rows[] = [
                $label,
                number_format((float) ($trend['datasets'][0]['data'][$idx] ?? 0), 1) . '%',
                number_format((float) ($trend['datasets'][1]['data'][$idx] ?? 0), 1) . '%',
                number_format((float) ($trend['datasets'][2]['data'][$idx] ?? 0), 1) . '%',
            ];
        }

        $rows[] = ['', '', '', ''];
        $rows[] = ['Kesimpulan Tren', $trend['summary_text'], '', ''];

        return new DashboardArraySheet(
            'Tren 6 Bulan',
            ['Bulan', 'Gizi Baik (%)', 'Berisiko (%)', 'Stunting / Kritis (%)'],
            $rows
        );
    }

    private function buildFollowUpCasesSheet(): DashboardArraySheet
    {
        $cases = $this->summary['followUpCases'] ?? [];
        $rows = [];

        foreach ($cases as $index => $case) {
            $rows[] = [
                $index + 1,
                $case['nama'],
                (string) $case['nik'],
                $case['usia'],
                $case['status'],
                $case['posyandu'],
                $case['tindak_lanjut'],
            ];
        }

        if ($rows === []) {
            $rows[] = [
                '-',
                'Tidak ada balita dengan status berisiko atau stunting pada periode ' . ($this->summary['activePeriodLabel'] ?? ''),
                '-',
                '-',
                '-',
                '-',
                '-',
            ];
        }

        return new DashboardArraySheet(
            'Kasus Tindak Lanjut',
            ['No', 'Nama Balita', 'NIK Orang Tua', 'Usia', 'Status Gizi', 'Posyandu / Alamat', 'Rekomendasi / Tindak Lanjut'],
            $rows
        );
    }
}
