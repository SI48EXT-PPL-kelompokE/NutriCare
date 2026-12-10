<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Monitoring Gizi - {{ $activePeriodLabel }}</title>
    <style>
        @page {
            margin: 18mm 14mm 16mm 14mm;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #0f766e;
            margin-bottom: 14px;
            padding-bottom: 8px;
        }

        .header-title {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 2px 0;
        }

        .header-subtitle {
            font-size: 10px;
            color: #475569;
            margin: 0;
        }

        .header-meta {
            text-align: right;
            font-size: 9px;
            color: #475569;
            vertical-align: top;
        }

        .badge-period {
            display: inline-block;
            background-color: #f0fdfa;
            color: #0f766e;
            border: 1px solid #99f6e4;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 9px;
            margin-bottom: 4px;
        }

        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin: 14px 0 6px 0;
            padding-left: 6px;
            border-left: 3px solid #0f766e;
        }

        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 10px -6px;
        }

        .kpi-card {
            width: 25%;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 9px 10px;
            vertical-align: top;
        }

        .kpi-label {
            font-size: 8.5px;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .kpi-value {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .kpi-unit {
            font-size: 9px;
            font-weight: normal;
            color: #64748b;
        }

        .kpi-note {
            font-size: 8.5px;
            color: #475569;
        }

        .two-col {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .two-col > tbody > tr > td {
            vertical-align: top;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        .data-table th {
            background-color: #f1f5f9;
            color: #475569;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            text-align: left;
            padding: 6px 7px;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
        }

        .data-table td {
            padding: 6px 7px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 9.2px;
            vertical-align: top;
        }

        .text-right {
            text-align: right;
        }

        .summary-bar {
            margin-top: 6px;
            padding: 6px 8px;
            background-color: #f0fdfa;
            border: 1px solid #ccfbf1;
            color: #115e59;
            font-size: 9px;
            font-weight: bold;
            border-radius: 4px;
        }

        .status-pill {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 8.2px;
            font-weight: bold;
        }

        .tone-danger {
            background-color: #ffe4e6;
            color: #be123c;
        }

        .tone-warning {
            background-color: #fef3c7;
            color: #92400e;
        }

        .muted {
            color: #64748b;
            font-size: 8.5px;
        }

        .footer-note {
            margin-top: 16px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 8.5px;
            color: #64748b;
        }

        .avoid-break {
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 65%; padding-bottom: 8px;">
                <p class="header-title">Laporan Monitoring Gizi &amp; Intervensi Balita</p>
                <p class="header-subtitle">NutriCare &middot; Puskesmas Kecamatan Sukajadi</p>
            </td>
            <td class="header-meta" style="width: 35%; padding-bottom: 8px;">
                <div class="badge-period">Periode: {{ $activePeriodLabel }}</div><br>
                Dicetak: {{ $generatedAt->format('d M Y, H:i') }} WIB<br>
                Oleh: {{ $generatedBy }}
            </td>
        </tr>
    </table>

    <div class="section-title">Ringkasan Indikator Kinerja Utama (KPI)</div>
    <table class="kpi-table avoid-break">
        <tr>
            <td class="kpi-card">
                <div class="kpi-label">Balita Terdaftar</div>
                <div class="kpi-value">{{ number_format($kpi['total_balita'], 0, ',', '.') }}</div>
                <div class="kpi-note">+{{ $kpi['balita_baru_bulan_ini'] }} balita baru bulan ini</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Perlu Perhatian Khusus</div>
                <div class="kpi-value">
                    {{ number_format($kpi['perhatian_khusus'], 0, ',', '.') }}
                    <span class="kpi-unit">({{ number_format($kpi['perhatian_persen'], 1) }}%)</span>
                </div>
                <div class="kpi-note">Risiko stunting &amp; gizi kurang</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Kehadiran Posyandu</div>
                <div class="kpi-value">{{ number_format($kpi['kehadiran_persen'], 1) }}%</div>
                <div class="kpi-note">Target SPM: {{ number_format($kpi['target_spm_persen'], 1) }}% &middot; {{ $kpi['presensi_catatan'] }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Ketersediaan Stok PMT</div>
                <div class="kpi-value">
                    {{ number_format($kpi['stok_pmt_paket'], 0, ',', '.') }}
                    <span class="kpi-unit">paket</span>
                </div>
                <div class="kpi-note">{{ $kpi['stok_pmt_badge'] }} &middot; {{ $kpi['stok_pmt_keterangan'] }}</div>
            </td>
        </tr>
    </table>

    <table class="two-col avoid-break">
        <tr>
            <td style="width: 44%; padding-right: 10px;">
                <div class="section-title">Distribusi Status Gizi (WHO)</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="text-right">Jumlah</th>
                            <th class="text-right">Persen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($distribution['items'] as $item)
                            <tr>
                                <td>{{ $item['label'] }}</td>
                                <td class="text-right">{{ number_format($item['count'], 0, ',', '.') }}</td>
                                <td class="text-right">{{ number_format($item['percent'], 1) }}%</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td><strong>Total Terpantau</strong></td>
                            <td class="text-right"><strong>{{ number_format($distribution['total'], 0, ',', '.') }}</strong></td>
                            <td class="text-right"><strong>100.0%</strong></td>
                        </tr>
                    </tbody>
                </table>
                <div class="summary-bar">
                    Target WHO: {{ $distribution['who_target'] }} &middot; Status: {{ $distribution['who_status'] }}
                </div>
            </td>

            <td style="width: 56%; padding-left: 10px;">
                <div class="section-title">Tren Status Gizi (6 Bulan Terakhir)</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th class="text-right">Gizi Baik</th>
                            <th class="text-right">Berisiko</th>
                            <th class="text-right">Stunting / Kritis</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($trendChart['labels'] as $idx => $label)
                            <tr>
                                <td>{{ $label }}</td>
                                <td class="text-right">{{ number_format($trendChart['datasets'][0]['data'][$idx] ?? 0, 1) }}%</td>
                                <td class="text-right">{{ number_format($trendChart['datasets'][1]['data'][$idx] ?? 0, 1) }}%</td>
                                <td class="text-right">{{ number_format($trendChart['datasets'][2]['data'][$idx] ?? 0, 1) }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="summary-bar">{{ $trendChart['summary_text'] }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Daftar Kasus Balita Perlu Tindak Lanjut ({{ count($followUpCases) }} kasus ditampilkan)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 24%;">Nama Balita &amp; NIK</th>
                <th style="width: 10%;">Usia</th>
                <th style="width: 15%;">Status Gizi</th>
                <th style="width: 20%;">Posyandu / Alamat</th>
                <th style="width: 26%;">Rekomendasi / Tindak Lanjut</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($followUpCases as $index => $case)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $case['nama'] }}</strong><br>
                        <span class="muted">NIK: {{ $case['nik'] }}</span>
                    </td>
                    <td>{{ $case['usia'] }}</td>
                    <td>
                        <span class="status-pill {{ $case['status_tone'] === 'danger' ? 'tone-danger' : 'tone-warning' }}">
                            {{ $case['status'] }}
                        </span>
                    </td>
                    <td>{{ $case['posyandu'] }}</td>
                    <td>{{ $case['tindak_lanjut'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: #64748b; padding: 14px;">
                        Tidak ada balita dengan status berisiko atau stunting pada periode {{ $activePeriodLabel }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        Dokumen ini dihasilkan otomatis oleh sistem NutriCare berdasarkan pengukuran KMS terbaru per balita sampai akhir periode {{ $activePeriodLabel }}.
    </div>
</body>
</html>
