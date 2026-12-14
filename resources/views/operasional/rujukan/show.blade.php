@extends('layouts.app')

@section('title', 'Detail Surat Rujukan - ' . $rujukan->nomor_surat)

@push('styles')
<style>
    .rujukan-detail {
        container: rujukan-detail / inline-size;
        max-width: 64rem;
        margin-inline: auto;
        min-width: 0;
        color: #0f172a;
    }

    .rujukan-detail :is(a, button):focus-visible {
        outline: 2px solid #0f766e;
        outline-offset: 2px;
    }

    .rujukan-detail__link {
        display: inline-flex;
        min-height: 2.5rem;
        align-items: center;
        gap: .45rem;
        color: #0f766e;
        font-size: .875rem;
        font-weight: 650;
    }

    .rujukan-detail__link:hover {
        color: #115e59;
        text-decoration: underline;
        text-underline-offset: .2em;
    }

    .rujukan-detail :is(a, button) svg {
        width: 1rem;
        height: 1rem;
        flex: none;
    }

    .rujukan-detail__heading {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        padding-block: .375rem 1.125rem;
    }

    .rujukan-detail__heading h1 {
        font-size: clamp(1.375rem, 4cqi, 1.875rem);
        font-weight: 750;
        line-height: 1.2;
        letter-spacing: -.025em;
    }

    .rujukan-detail__meta,
    .rujukan-detail__actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .5rem;
    }

    .rujukan-detail__meta { margin-top: .625rem; }

    .rujukan-detail__number,
    .rujukan-detail__status {
        border-radius: .5rem;
        padding: .375rem .625rem;
        font-size: .75rem;
        font-weight: 650;
        line-height: 1.25;
    }

    .rujukan-detail__number {
        border: 1px solid #99f6e4;
        background: #f0fdfa;
        color: #115e59;
        font-family: ui-monospace, monospace;
        overflow-wrap: anywhere;
    }

    .rujukan-detail__status { background: #fef3c7; color: #92400e; }
    .rujukan-detail__status--proses { background: #dbeafe; color: #1e40af; }
    .rujukan-detail__status--selesai { background: #d1fae5; color: #065f46; }

    .rujukan-detail__actions form { margin: 0; }

    .rujukan-detail__button {
        display: inline-flex;
        min-height: 2.75rem;
        align-items: center;
        justify-content: center;
        gap: .45rem;
        padding: .625rem .875rem;
        border: 1px solid #cbd5e1;
        border-radius: .5rem;
        background: #fff;
        color: #334155;
        font-size: .875rem;
        font-weight: 650;
        line-height: 1.25;
    }

    .rujukan-detail__button:hover { background: #f1f5f9; }
    .rujukan-detail__button--primary { border-color: #00685f; background: #00685f; color: #fff; }
    .rujukan-detail__button--primary:hover { border-color: #115e59; background: #115e59; }
    .rujukan-detail__button--danger { color: #be123c; }
    .rujukan-detail__button--danger:hover { border-color: #fecdd3; background: #fff1f2; }

    .rujukan-detail__notice {
        margin-bottom: 1rem;
        padding: .75rem 1rem;
        border: 1px solid #a7f3d0;
        border-radius: .625rem;
        background: #ecfdf5;
        color: #065f46;
        font-size: .875rem;
    }

    .rujukan-detail__layout,
    .rujukan-detail__stack {
        display: grid;
        min-width: 0;
        gap: 1rem;
        align-content: start;
    }

    .rujukan-detail__card {
        min-width: 0;
        padding: clamp(1rem, 3cqi, 1.5rem);
        border: 1px solid #dbe3ec;
        border-radius: .875rem;
        background: #fff;
    }

    .rujukan-detail h2 {
        margin-bottom: .875rem;
        font-size: 1rem;
        font-weight: 700;
    }

    .rujukan-detail dl { margin: 0; }
    .rujukan-detail dt,
    .rujukan-detail__muted { color: #475569; font-size: .8125rem; }

    .rujukan-detail dd {
        margin: .25rem 0 0;
        overflow-wrap: anywhere;
        font-size: .875rem;
        font-weight: 600;
    }

    .rujukan-detail__identity,
    .rujukan-detail__measurements {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .875rem 1rem;
    }

    .rujukan-detail__card dt:not(:first-child) { margin-top: .875rem; }

    .rujukan-detail__diagnosis dd:last-child,
    .rujukan-detail__measurements > div {
        padding: .75rem;
        border-radius: .625rem;
        background: #f6f8fa;
    }

    .rujukan-detail__diagnosis dd:last-child {
        font-weight: 400;
        line-height: 1.6;
        white-space: pre-line;
    }

    .rujukan-detail__qr {
        width: max-content;
        max-width: 100%;
        margin: .875rem auto;
        padding: .625rem;
        border: 1px solid #dbe3ec;
        border-radius: .625rem;
        background: #fff;
    }

    .rujukan-detail__qr svg { display: block; max-width: 100%; height: auto; }

    .rujukan-detail__code {
        color: #334155;
        font: .75rem/1.4 ui-monospace, monospace;
        overflow-wrap: anywhere;
    }

    @container rujukan-detail (min-width: 45rem) {
        .rujukan-detail__layout { grid-template-columns: minmax(0, 1fr) 15.5rem; }
    }

    @container rujukan-detail (min-width: 53rem) {
        .rujukan-detail__measurements { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }

    @container rujukan-detail (max-width: 27rem) {
        .rujukan-detail__actions { width: 100%; }
    }

    @container rujukan-detail (max-width: 20rem) {
        .rujukan-detail__identity { grid-template-columns: minmax(0, 1fr); }
    }
</style>
@endpush

@section('content')
@php
    $balita = $rujukan->balita;
    $wali = $balita?->orangTua;
    $penerbit = $rujukan->nakes;
    $latestKms = $balita?->pengukuranKms?->first();
    $verifyUrl = route('rujukan.verify', ['code' => $rujukan->qr_verification_code]);
    $statusLabel = match ($rujukan->status_follow_up) {
        'selesai' => 'Selesai',
        'proses' => 'Sedang diproses',
        default => 'Belum diproses',
    };
    $jenisKelamin = match ($balita?->jenis_kelamin) {
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
        default => '—',
    };
@endphp
<div class="rujukan-detail">
    <a href="{{ route('rujukan.index') }}" class="rujukan-detail__link">
        <svg aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m7 7-7-7 7-7"/>
        </svg>
        Kembali ke Daftar Rujukan
    </a>

    <header class="rujukan-detail__heading">
        <div>
            <h1>Surat Rujukan Pasien Balita</h1>
            <div class="rujukan-detail__meta">
                <span class="rujukan-detail__number">{{ $rujukan->nomor_surat }}</span>
                <span @class([
                    'rujukan-detail__status',
                    'rujukan-detail__status--selesai' => $rujukan->status_follow_up === 'selesai',
                    'rujukan-detail__status--proses' => $rujukan->status_follow_up === 'proses',
                ])>{{ $statusLabel }}</span>
            </div>
        </div>

        <div class="rujukan-detail__actions">
            <a href="{{ route('rujukan.pdf', $rujukan) }}" target="_blank" rel="noopener" class="rujukan-detail__button rujukan-detail__button--primary">
                <svg aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v12m-5-5 5 5 5-5M5 16v4h14v-4"/>
                </svg>
                Cetak / Unduh PDF
            </a>

            @can('update', $rujukan)
                <a href="{{ route('rujukan.edit', $rujukan) }}" class="rujukan-detail__button">Edit Surat</a>
            @endcan

            @can('delete', $rujukan)
                <form method="POST" action="{{ route('rujukan.destroy', $rujukan) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus surat rujukan ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rujukan-detail__button rujukan-detail__button--danger">Hapus</button>
                </form>
            @endcan
        </div>
    </header>

    @if(session('success'))
        <p role="status" class="rujukan-detail__notice">{{ session('success') }}</p>
    @endif

    <div class="rujukan-detail__layout">
        <div class="rujukan-detail__stack">
            <section aria-labelledby="tujuan-rujukan" class="rujukan-detail__card">
                <h2 id="tujuan-rujukan">Tujuan dan Alasan Rujukan</h2>
                <dl class="rujukan-detail__diagnosis">
                    <dt>Fasilitas kesehatan tujuan</dt>
                    <dd>{{ $rujukan->faskes_tujuan }}</dd>
                    <dt>Alasan / diagnosis klinis</dt>
                    <dd>{{ $rujukan->alasan }}</dd>
                </dl>
            </section>

            <section aria-labelledby="identitas-rujukan" class="rujukan-detail__card">
                <h2 id="identitas-rujukan">Identitas Pasien dan Wali</h2>
                <dl class="rujukan-detail__identity">
                    <div><dt>Nama balita</dt><dd>{{ $balita?->name ?? '—' }}</dd></div>
                    <div><dt>Nama orang tua / wali</dt><dd>{{ $wali?->name ?? '—' }}</dd></div>
                    <div><dt>Jenis kelamin</dt><dd>{{ $jenisKelamin }}</dd></div>
                    <div><dt>NIK orang tua</dt><dd>{{ $wali?->nik ?? '—' }}</dd></div>
                    <div><dt>Tanggal lahir</dt><dd>{{ $balita?->birth_date?->format('d F Y') ?? '—' }}</dd></div>
                    <div><dt>Kontak telepon</dt><dd>{{ $wali?->phone ?? '—' }}</dd></div>
                </dl>
            </section>

            @if($latestKms)
                <section aria-labelledby="kms-rujukan" class="rujukan-detail__card">
                    <h2 id="kms-rujukan">Pengukuran KMS Terakhir</h2>
                    <dl class="rujukan-detail__measurements">
                        <div><dt>Berat badan</dt><dd>{{ $latestKms->berat_badan }} kg</dd></div>
                        <div><dt>Tinggi badan</dt><dd>{{ $latestKms->tinggi_badan }} cm</dd></div>
                        <div><dt>LiLA</dt><dd>{{ $latestKms->lingkar_lengan_atas !== null ? $latestKms->lingkar_lengan_atas . ' cm' : '—' }}</dd></div>
                        <div><dt>Status gizi</dt><dd>{{ $latestKms->status_gizi?->label() ?? 'Belum tercatat' }}</dd></div>
                    </dl>
                </section>
            @endif
        </div>

        <aside aria-label="Verifikasi dan penerbit surat" class="rujukan-detail__stack">
            <section aria-labelledby="verifikasi-rujukan" class="rujukan-detail__card">
                <h2 id="verifikasi-rujukan">Verifikasi Surat</h2>
                <div class="rujukan-detail__qr" role="img" aria-label="Kode QR verifikasi surat">
                    {!! SimpleSoftwareIO\QrCode\Facades\QrCode::size(160)->generate($verifyUrl) !!}
                </div>
                <p class="rujukan-detail__muted">Kode verifikasi</p>
                <p class="rujukan-detail__code">{{ $rujukan->qr_verification_code }}</p>
                <a href="{{ $verifyUrl }}" target="_blank" rel="noopener" class="rujukan-detail__link">Buka Halaman Verifikasi</a>
            </section>

            <section aria-labelledby="penerbit-rujukan" class="rujukan-detail__card">
                <h2 id="penerbit-rujukan">Penerbit Surat</h2>
                <dl>
                    <dt>Tenaga kesehatan</dt>
                    <dd>{{ $penerbit?->name ?? '—' }}</dd>
                    @if($penerbit?->nip)
                        <dd class="rujukan-detail__muted">NIP {{ $penerbit->nip }}</dd>
                    @endif
                    <dt>Tanggal terbit</dt>
                    <dd>{{ $rujukan->created_at->format('d F Y, H:i') }} WIB</dd>
                </dl>
            </section>
        </aside>
    </div>
</div>
@endsection
