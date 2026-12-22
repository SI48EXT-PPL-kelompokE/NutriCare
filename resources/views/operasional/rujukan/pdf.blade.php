<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Rujukan - {{ $surat->nomor_surat }}</title>
    <style>
        @page {
            margin: 1.5cm 2cm 1.5cm 2cm;
            size: A4 portrait;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #1a1a1a;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-bottom: 3px double #000;
            padding-bottom: 8px;
            margin-bottom: 20px;
        }
        .header-title {
            text-align: center;
        }
        .header-title h2 {
            margin: 0;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header-title h1 {
            margin: 2px 0;
            font-size: 16pt;
            font-weight: 800;
            text-transform: uppercase;
            color: #00685F;
        }
        .header-title p {
            margin: 0;
            font-size: 9pt;
            color: #555;
        }
        .doc-title {
            text-align: center;
            margin: 15px 0 20px 0;
        }
        .doc-title h3 {
            margin: 0;
            font-size: 13pt;
            text-decoration: underline;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .doc-title p {
            margin: 3px 0 0 0;
            font-size: 10pt;
            font-family: 'Courier New', Courier, monospace;
            font-weight: bold;
        }
        .content-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .content-table td {
            padding: 4px 0;
            vertical-align: top;
            font-size: 10.5pt;
        }
        .label-col {
            width: 32%;
            font-weight: bold;
            color: #333;
        }
        .colon-col {
            width: 3%;
            text-align: center;
        }
        .value-col {
            width: 65%;
        }
        .section-header {
            font-size: 11pt;
            font-weight: bold;
            color: #00685F;
            border-bottom: 1px solid #ddd;
            padding-bottom: 3px;
            margin: 15px 0 8px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .box-diagnosis {
            border: 1px solid #ccc;
            background-color: #fcfcfc;
            padding: 10px 12px;
            border-radius: 4px;
            font-size: 10.5pt;
            line-height: 1.5;
            margin-top: 5px;
            margin-bottom: 15px;
        }
        .signature-table {
            width: 100%;
            margin-top: 25px;
            border-collapse: collapse;
        }
        .signature-table td {
            vertical-align: top;
        }
        .qr-box {
            text-align: center;
            width: 45%;
            border: 1px dashed #bbb;
            padding: 8px;
            background-color: #fafafa;
        }
        .qr-box p {
            margin: 4px 0 0 0;
            font-size: 8pt;
            color: #555;
        }
        .sign-box {
            text-align: center;
            width: 55%;
        }
        .sign-space {
            height: 65px;
        }
    </style>
</head>
<body>

    <!-- Kop Surat -->
    <table class="header-table">
        <tr>
            <td class="header-title">
                <h2>Layanan Rujukan Posyandu</h2>
                <h1>{{ config('app.name') }}</h1>
            </td>
        </tr>
    </table>

    <!-- Judul Dokumen -->
    <div class="doc-title">
        <h3>Surat Rujukan Pasien Balita</h3>
        <p>Nomor: {{ $surat->nomor_surat }}</p>
    </div>

    <p style="margin-bottom: 12px; font-size: 10.5pt;">
        Kepada Yth.<br>
        <strong>Dokter / Petugas Medis Spesialis</strong><br>
        di <strong>{{ $surat->faskes_tujuan }}</strong>
    </p>

    <p style="margin-bottom: 10px; font-size: 10.5pt;">
        Dengan hormat,<br>
        Bersama surat ini kami merujuk pasien balita binaan Posyandu dengan identitas sebagai berikut:
    </p>

    <!-- Data Pasien -->
    <div class="section-header">I. Identitas Pasien Balita</div>
    <table class="content-table">
        <tr>
            <td class="label-col">Nama Lengkap Balita</td>
            <td class="colon-col">:</td>
            <td class="value-col"><strong>{{ $surat->balita?->name }}</strong></td>
        </tr>
        <tr>
            <td class="label-col">Jenis Kelamin</td>
            <td class="colon-col">:</td>
            <td class="value-col">{{ $surat->balita?->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
        </tr>
        <tr>
            <td class="label-col">Tanggal Lahir / Usia</td>
            <td class="colon-col">:</td>
            <td class="value-col">
                {{ $surat->balita?->birth_date?->format('d F Y') ?? '-' }}
                @if($surat->balita?->birth_date && $surat->created_at)
                    ({{ (int) $surat->balita->birth_date->diffInMonths($surat->created_at) }} bulan saat surat diterbitkan)
                @endif
            </td>
        </tr>
        <tr>
            <td class="label-col">Nama Orang Tua / Wali</td>
            <td class="colon-col">:</td>
            <td class="value-col">{{ $surat->balita?->orangTua?->name ?? '-' }} (NIK: {{ $surat->balita?->orangTua?->nik ?? '-' }})</td>
        </tr>
        <tr>
            <td class="label-col">Nomor Kontak Orang Tua</td>
            <td class="colon-col">:</td>
            <td class="value-col">{{ $surat->balita?->orangTua?->phone ?? '-' }}</td>
        </tr>
    </table>

    <!-- Data Antropometri KMS Terakhir -->
    @if($latestKms)
    <div class="section-header">II. Hasil Pemantauan KMS Terakhir ({{ $latestKms->date?->format('d/m/Y') }})</div>
    <table class="content-table">
        <tr>
            <td class="label-col">Berat Badan (BB)</td>
            <td class="colon-col">:</td>
            <td class="value-col"><strong>{{ $latestKms->berat_badan }} kg</strong></td>
        </tr>
        <tr>
            <td class="label-col">Tinggi / Panjang Badan (TB)</td>
            <td class="colon-col">:</td>
            <td class="value-col"><strong>{{ $latestKms->tinggi_badan }} cm</strong></td>
        </tr>
        @if($latestKms->lingkar_lengan_atas)
        <tr>
            <td class="label-col">Lingkar Lengan Atas (LiLA)</td>
            <td class="colon-col">:</td>
            <td class="value-col">{{ $latestKms->lingkar_lengan_atas }} cm</td>
        </tr>
        @endif
        <tr>
            <td class="label-col">Status Gizi Antropometri</td>
            <td class="colon-col">:</td>
            <td class="value-col"><strong>{{ $latestKms->status_gizi ?? 'Belum tercatat' }}</strong></td>
        </tr>
    </table>
    @endif

    <!-- Alasan Rujukan -->
    <div class="section-header">{{ $latestKms ? 'III' : 'II' }}. Alasan Rujukan & Diagnosis Awal</div>
    <div class="box-diagnosis">
        {{ $surat->alasan }}
    </div>

    <p style="font-size: 10.5pt; margin-top: 10px;">
        Mohon bantuan pemeriksaan, penatalaksanaan medis, dan evaluasi lebih lanjut. Atas perhatian dan kerja sama rekan sejawat, kami sampaikan terima kasih.
    </p>

    <!-- Tanda Tangan & QR Code Verifikasi -->
    <table class="signature-table">
        <tr>
            <td class="qr-box">
                <div style="margin-bottom: 4px;">
                    <img src="data:image/svg+xml;base64,{{ base64_encode($qrSvg) }}" width="110" height="110" alt="QR Verifikasi" />
                </div>
                <strong style="font-size: 8.5pt; color: #00685F;">Pindai untuk Verifikasi Keaslian</strong>
                <p>Dokumen ini tervalidasi secara digital pada sistem NutriCare.</p>
                <p style="font-family: monospace; font-size: 7pt; color: #777;">{{ $surat->qr_verification_code }}</p>
            </td>
            <td class="sign-box">
                <p style="margin: 0; font-size: 10.5pt;">Dikeluarkan pada: {{ $surat->created_at->format('d F Y') }}</p>
                <p style="margin: 2px 0 0 0; font-weight: bold; font-size: 10.5pt;">Tenaga Kesehatan Penanggung Jawab,</p>
                <div class="sign-space"></div>
                <p style="margin: 0; font-weight: bold; font-size: 11pt; text-decoration: underline;">{{ $surat->nakes?->name ?? 'Tenaga Medis' }}</p>
                <p style="margin: 2px 0 0 0; font-size: 9.5pt; color: #444;">NIP: {{ $surat->nakes?->nip ?? '........................' }}</p>
            </td>
        </tr>
    </table>

</body>
</html>
