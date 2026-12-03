<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Imunisasi Balita - {{ $kartu['identitas']['nama'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 14mm 22mm 14mm;
        }

        body {
            color: #23332d;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9pt;
            line-height: 1.35;
        }

        h1, h2, p {
            margin: 0;
        }

        h1 {
            color: #145746;
            font-size: 18pt;
            margin-bottom: 3px;
        }

        h2 {
            color: #145746;
            font-size: 11pt;
            margin: 15px 0 6px;
        }

        .subtitle {
            color: #53665e;
            font-size: 9pt;
        }

        .header,
        .identity,
        .summary,
        .history,
        .schedule {
            width: 100%;
            border-collapse: collapse;
        }

        .header td {
            border-bottom: 2px solid #145746;
            padding: 0 0 8px;
            vertical-align: middle;
        }

        .identity {
            margin-top: 10px;
        }

        .identity td {
            border: 1px solid #cbd8d1;
            padding: 5px 7px;
            vertical-align: top;
        }

        .identity .label {
            color: #53665e;
            font-size: 8pt;
            width: 22%;
        }

        .identity .value {
            font-weight: bold;
            width: 28%;
        }

        .qr-cell {
            text-align: center;
            width: 20%;
        }

        .qr-cell img {
            height: 82px;
            width: 82px;
        }

        .qr-code {
            color: #53665e;
            font-size: 7pt;
            word-wrap: break-word;
        }

        .incomplete {
            background: #fff4d6;
            border: 1px solid #e8bd54;
            color: #553d08;
            margin-top: 10px;
            padding: 9px;
        }

        .summary {
            margin: 7px 0 10px;
        }

        .summary td {
            background: #eef5f0;
            border: 1px solid #cbd8d1;
            padding: 7px;
            text-align: center;
            width: 25%;
        }

        .summary strong {
            color: #145746;
            display: block;
            font-size: 12pt;
        }

        .history th,
        .schedule th {
            background: #e8f1eb;
            color: #183e31;
            font-weight: bold;
            text-align: left;
        }

        .history th,
        .history td,
        .schedule th,
        .schedule td {
            border: 1px solid #cbd8d1;
            padding: 5px 6px;
            vertical-align: top;
        }

        .history thead,
        .schedule thead {
            display: table-header-group;
        }

        .history tr,
        .schedule tr {
            page-break-inside: avoid;
        }

        .group-row th {
            background: #dcebe1;
            color: #145746;
            page-break-inside: avoid;
        }

        .status-sudah {
            color: #166534;
        }

        .status-waktunya {
            color: #854d0e;
        }

        .status-terlambat {
            color: #9f1239;
        }

        .status-belum {
            color: #475569;
        }

        .empty-row {
            color: #53665e;
            text-align: center;
        }

        .footnote {
            border-top: 1px solid #cbd8d1;
            color: #53665e;
            font-size: 8pt;
            margin-top: 12px;
            padding-top: 7px;
        }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <h1>Kartu Imunisasi Balita</h1>
                <p class="subtitle">NutriCare - Sistem Monitoring Gizi dan Stunting Balita</p>
            </td>
        </tr>
    </table>

    <h2>Identitas Balita</h2>
    <table class="identity">
        <tr>
            <td class="label">Nama</td>
            <td class="value">{{ $kartu['identitas']['nama'] }}</td>
            <td class="qr-cell" rowspan="3">
                @if($kartu['qr_data_uri'])
                    <img src="{{ $kartu['qr_data_uri'] }}" alt="Kode QR balita">
                    <p class="qr-code">{{ $kartu['identitas']['kode_qr'] }}</p>
                @elseif($kartu['identitas']['kode_qr'])
                    <p class="label">Kode QR</p>
                    <p class="qr-code">{{ $kartu['identitas']['kode_qr'] }}</p>
                @else
                    <p class="label">Kode QR tidak tersedia</p>
                @endif
            </td>
        </tr>
        <tr>
            <td class="label">Jenis kelamin</td>
            <td class="value">{{ $kartu['identitas']['jenis_kelamin'] }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal lahir</td>
            <td class="value">{{ $kartu['identitas']['tanggal_lahir'] }}</td>
        </tr>
        <tr>
            <td class="label">Usia saat dicetak</td>
            <td class="value">{{ $kartu['identitas']['usia_label'] }}</td>
            <td class="label">Nama orang tua: <strong>{{ $kartu['identitas']['nama_orang_tua'] }}</strong></td>
        </tr>
    </table>

    <h2>Riwayat Imunisasi</h2>
    @if($kartu['riwayat_kosong'])
        <div class="incomplete">
            <strong>Data belum lengkap:</strong> belum ada riwayat imunisasi yang tercatat untuk balita ini.
            Jika imunisasi sudah pernah diberikan, mohon catat riwayatnya (mis. dari Buku KIA).
        </div>
    @endif
    <table class="history">
        <thead>
            <tr>
                <th style="width: 18%;">Tanggal</th>
                <th style="width: 38%;">Vaksin</th>
                <th style="width: 20%;">No. Batch</th>
                <th style="width: 24%;">Petugas</th>
            </tr>
        </thead>
        <tbody>
            @forelse($kartu['riwayat'] as $catatan)
                <tr>
                    <td>{{ $catatan['tanggal_label'] }}</td>
                    <td>{{ $catatan['vaksin'] }}</td>
                    <td>{{ $catatan['no_batch'] }}</td>
                    <td>{{ $catatan['petugas'] }}</td>
                </tr>
            @empty
                <tr>
                    <td class="empty-row" colspan="4">Belum ada riwayat imunisasi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>Jadwal Imunisasi Wajib</h2>
    <table class="summary">
        <tr>
            <td><strong>{{ $kartu['ringkasan']['selesai'] }}</strong>Sudah diberikan</td>
            <td><strong>{{ $kartu['ringkasan']['waktunya'] }}</strong>Waktunya diberikan</td>
            <td><strong>{{ $kartu['ringkasan']['terlambat'] }}</strong>Terlambat</td>
            <td><strong>{{ $kartu['ringkasan']['persen_kelengkapan'] }}%</strong>Kelengkapan sesuai usia</td>
        </tr>
    </table>
    <table class="schedule">
        <thead>
            <tr>
                <th style="width: 35%;">Vaksin</th>
                <th style="width: 20%;">Tanggal target</th>
                <th style="width: 25%;">Status</th>
                <th style="width: 20%;">Tanggal diberikan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($kartu['kelompok_jadwal'] as $kelompok)
                <tr class="group-row">
                    <th colspan="4">
                        Usia {{ $kelompok['usia_bulan'] }} bulan - {{ $kelompok['tanggal_target'] }}
                    </th>
                </tr>
                @foreach($kelompok['item'] as $item)
                    @php
                        $status = match ($item['status']) {
                            'sudah' => ['Sudah diberikan', 'status-sudah'],
                            'waktunya' => ['Waktunya diberikan', 'status-waktunya'],
                            'terlambat' => [$item['label_terlambat'], 'status-terlambat'],
                            default => ['Belum waktunya', 'status-belum'],
                        };
                    @endphp
                    <tr>
                        <td>{{ $item['label'] }}</td>
                        <td>{{ \Carbon\Carbon::parse($item['tanggal_target'])->locale('id')->isoFormat('D MMM YYYY') }}</td>
                        <td class="{{ $status[1] }}">{{ $status[0] }}</td>
                        <td>
                            {{ $item['diberikan']
                                ? \Carbon\Carbon::parse($item['diberikan']['tanggal'])->locale('id')->isoFormat('D MMM YYYY')
                                : '-' }}
                        </td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    <p class="footnote">
        Kartu ini adalah ringkasan data NutriCare dan berfungsi sebagai alat bantu pemantauan, bukan pengganti Buku KIA.
        Keputusan pemberian imunisasi ditetapkan oleh tenaga kesehatan. Jadwal mengikuti jadwal imunisasi rutin Kemenkes;
        tidak mencakup JE (daerah endemis) dan imunisasi usia sekolah.
    </p>
</body>
</html>
