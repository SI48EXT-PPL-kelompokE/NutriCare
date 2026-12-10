<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Berita Acara Serah Terima PMT - {{ $bastNumber }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 15mm 18mm 15mm;
        }

        body {
            color: #1e293b;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5pt;
            line-height: 1.45;
        }

        h1, h2, h3, p {
            margin: 0;
        }

        .kop {
            border-bottom: 2.5px solid #0f766e;
            padding-bottom: 10px;
            margin-bottom: 14px;
            width: 100%;
            border-collapse: collapse;
        }

        .kop-title {
            color: #0f766e;
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: 0.4px;
        }

        .kop-sub {
            color: #475569;
            font-size: 8.5pt;
            margin-top: 2px;
        }

        .doc-title-box {
            text-align: center;
            margin-bottom: 14px;
            padding: 8px 12px;
            background: #f0fdfa;
            border: 1px solid #99f6e4;
        }

        .doc-title {
            font-size: 12pt;
            font-weight: bold;
            color: #115e59;
            text-transform: uppercase;
        }

        .doc-number {
            font-size: 8.5pt;
            color: #334155;
            margin-top: 3px;
        }

        .section-title {
            color: #0f766e;
            font-size: 10pt;
            font-weight: bold;
            margin: 14px 0 6px;
            border-left: 3px solid #0f766e;
            padding-left: 7px;
        }

        .meta-table,
        .detail-table,
        .sign-table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
            vertical-align: top;
        }

        .meta-label {
            width: 24%;
            background: #f8fafc;
            color: #475569;
            font-size: 8.5pt;
        }

        .meta-value {
            width: 26%;
            font-weight: bold;
            color: #0f172a;
        }

        .detail-table th {
            background: #e6f4f1;
            color: #115e59;
            border: 1px solid #99f6e4;
            padding: 6px 8px;
            text-align: left;
            font-size: 8.5pt;
        }

        .detail-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            vertical-align: top;
            font-size: 8.5pt;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .badge-status {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 8pt;
            font-weight: bold;
            background: #dcfce7;
            color: #166534;
            text-transform: uppercase;
        }

        .statement {
            margin: 12px 0;
            text-align: justify;
            font-size: 9pt;
            color: #334155;
        }

        .sign-table {
            margin-top: 18px;
        }

        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 6px 12px;
        }

        .sign-box {
            height: 76px;
            margin: 6px auto;
            border-bottom: 1px dashed #94a3b8;
            width: 80%;
            text-align: center;
            vertical-align: middle;
        }

        .sign-box img {
            max-height: 70px;
            max-width: 190px;
        }

        .sign-name {
            font-weight: bold;
            color: #0f172a;
            margin-top: 4px;
        }

        .sign-role {
            font-size: 8pt;
            color: #64748b;
        }

        .footnote {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 7.5pt;
            color: #64748b;
        }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td>
                <div class="kop-title">NUTRICARE &mdash; PUSKESMAS KECAMATAN SUKAJADI</div>
                <div class="kop-sub">Platform Monitoring Gizi, Intervensi Stunting Balita &amp; Logistik Pemberian Makanan Tambahan (PMT)</div>
            </td>
        </tr>
    </table>

    <div class="doc-title-box">
        <div class="doc-title">Berita Acara Serah Terima (BAST) Bantuan PMT</div>
        <div class="doc-number">Nomor: <strong>{{ $bastNumber }}</strong></div>
    </div>

    <p class="statement">
        Pada hari ini, tanggal <strong>{{ $distribusi->handover_date?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y') }}</strong>,
        telah dilaksanakan penyerahan bantuan Pemberian Makanan Tambahan (PMT) kepada balita penerima manfaat melalui layanan Posyandu NutriCare
        dengan rincian sebagai berikut:
    </p>

    <div class="section-title">A. Identitas Penerima Manfaat</div>
    <table class="meta-table">
        <tr>
            <td class="meta-label">Nama Balita</td>
            <td class="meta-value">{{ $distribusi->balita?->name ?? '-' }}</td>
            <td class="meta-label">Kode QR Balita</td>
            <td class="meta-value">{{ $distribusi->balita?->qr_code ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Tanggal Lahir / Usia</td>
            <td class="meta-value">{{ $distribusi->balita?->birth_date?->translatedFormat('d M Y') ?? '-' }} ({{ $ageMonths }} bulan)</td>
            <td class="meta-label">Jenis Kelamin</td>
            <td class="meta-value">{{ $distribusi->balita?->jenis_kelamin === 'L' ? 'Laki-laki' : ($distribusi->balita?->jenis_kelamin === 'P' ? 'Perempuan' : ($distribusi->balita?->jenis_kelamin ?? '-')) }}</td>
        </tr>
        <tr>
            <td class="meta-label">Nama Orang Tua / Wali</td>
            <td class="meta-value">{{ $distribusi->balita?->orangTua?->name ?? '-' }}</td>
            <td class="meta-label">NIK Orang Tua</td>
            <td class="meta-value">{{ $distribusi->balita?->orangTua?->nik ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Alamat</td>
            <td colspan="3" style="font-weight: normal;">{{ $distribusi->balita?->orangTua?->alamat ?? '-' }}</td>
        </tr>
    </table>

    <div class="section-title">B. Rincian Paket PMT yang Diserahkan</div>
    <table class="meta-table">
        <tr>
            <td class="meta-label">Nama Paket PMT</td>
            <td class="meta-value">{{ $distribusi->paket?->nama_paket_pmt ?? '-' }}</td>
            <td class="meta-label">Jumlah Diserahkan</td>
            <td class="meta-value">{{ number_format((float) $distribusi->jumlah, 0, ',', '.') }} {{ $distribusi->paket?->unit_type ?? 'paket' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Sasaran Usia Paket</td>
            <td class="meta-value">{{ $distribusi->paket?->min_age_target }}&ndash;{{ $distribusi->paket?->max_age_target }} Bulan</td>
            <td class="meta-label">Status Penyaluran</td>
            <td class="meta-value"><span class="badge-status">{{ strtoupper($distribusi->status) }}</span></td>
        </tr>
        <tr>
            <td class="meta-label">Kandungan Nutrisi / Paket</td>
            <td colspan="3" style="font-weight: normal;">
                Energi: <strong>{{ $distribusi->paket?->total_energi_kcal ?? 0 }} kkal</strong> &bull;
                Protein: <strong>{{ $distribusi->paket?->total_protein ?? 0 }} g</strong> &bull;
                Lemak: <strong>{{ $distribusi->paket?->total_lemak ?? 0 }} g</strong> &bull;
                Karbohidrat: <strong>{{ $distribusi->paket?->total_karbohidrat ?? 0 }} g</strong>
            </td>
        </tr>
        @if ($distribusi->catatan)
        <tr>
            <td class="meta-label">Catatan Petugas</td>
            <td colspan="3" style="font-weight: normal;">{{ $distribusi->catatan }}</td>
        </tr>
        @endif
    </table>

    <div class="section-title">C. Rincian Batch Stok Gudang yang Dipotong (Metode FEFO)</div>
    <table class="detail-table">
        <thead>
            <tr>
                <th style="width: 7%;" class="text-center">No</th>
                <th style="width: 35%;">Nama Bahan PMT</th>
                <th style="width: 22%;">Nomor Batch</th>
                <th style="width: 18%;">Kedaluwarsa (ED)</th>
                <th style="width: 18%;" class="text-right">Jumlah Diambil</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($distribusi->detailDistribusiStok as $idx => $detail)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $detail->stok?->barang?->nama ?? 'Bahan PMT' }}</td>
                    <td><strong>{{ $detail->stok?->no_batch ?? '-' }}</strong></td>
                    <td>{{ $detail->stok?->exp_date?->translatedFormat('d M Y') ?? '-' }}</td>
                    <td class="text-right">
                        <strong>{{ number_format((float) $detail->jumlah_diambil, 2, ',', '.') }}</strong>
                        {{ $detail->stok?->barang?->unit_type ?? '' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center" style="color: #64748b;">
                        Tidak ada catatan pemotongan batch stok (status dibatalkan atau paket tanpa komposisi).
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="statement">
        Demikian Berita Acara Serah Terima (BAST) ini dibuat dengan sebenar-benarnya sebagai bukti resmi penyaluran logistik PMT
        dan pertanggungjawaban pengurangan stok gudang Posyandu secara otomatis.
    </p>

    <table class="sign-table">
        <tr>
            <td>
                <div>Yang Menyerahkan,</div>
                <div class="sign-role">Petugas / Kader Posyandu</div>
                <div class="sign-box"></div>
                <div class="sign-name">{{ $distribusi->petugas?->name ?? 'Petugas Posyandu' }}</div>
                <div class="sign-role">{{ $distribusi->petugas?->role?->name_role ?? 'Kader Posyandu' }}</div>
            </td>
            <td>
                <div>Yang Menerima,</div>
                <div class="sign-role">Orang Tua / Wali Balita</div>
                <div class="sign-box">
                    @if ($distribusi->signature_data)
                        <img src="{{ $distribusi->signature_data }}" alt="Tanda Tangan Digital Penerima">
                    @endif
                </div>
                <div class="sign-name">{{ $distribusi->balita?->orangTua?->name ?? 'Orang Tua / Wali' }}</div>
                <div class="sign-role">Wali dari {{ $distribusi->balita?->name ?? 'Balita' }}</div>
            </td>
        </tr>
    </table>

    <p class="footnote">
        Dokumen ini diterbitkan secara elektronik oleh sistem NutriCare pada {{ now()->translatedFormat('d F Y, H:i') }} WIB.
        ID Transaksi: #{{ $distribusi->id }} &bull; Nomor BAST: {{ $bastNumber }}.
    </p>
</body>
</html>
