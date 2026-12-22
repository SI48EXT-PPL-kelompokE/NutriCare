@extends('layouts.app')

@section('title', 'Detail Reservasi Kunjungan')

@push('styles')
<style>
    .reservasi-detail {
        container: reservasi-detail / inline-size;
        max-width: 64rem;
        min-width: 0;
        margin-inline: auto;
        color: #0f172a;
    }

    .reservasi-detail__back {
        display: inline-flex;
        min-height: 2.5rem;
        align-items: center;
        color: #0f766e;
        font-size: .875rem;
        font-weight: 650;
    }

    .reservasi-detail__back:hover { text-decoration: underline; }

    .reservasi-detail__heading {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: .625rem 1rem;
        padding-block: .375rem 1.125rem;
    }

    .reservasi-detail h1 {
        font-size: clamp(1.375rem, 4cqi, 1.875rem);
        font-weight: 750;
        line-height: 1.2;
        letter-spacing: -.025em;
    }

    .reservasi-detail__meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .5rem;
    }

    .reservasi-detail__ticket,
    .reservasi-detail__status {
        padding: .3rem .55rem;
        border-radius: .375rem;
        background: #e2e8f0;
        color: #334155;
        font-size: .75rem;
        font-weight: 650;
    }

    .reservasi-detail__ticket {
        background: #f0fdfa;
        color: #115e59;
        font-family: ui-monospace, monospace;
    }

    .reservasi-detail__status { border: 1px solid #cbd5e1; border-radius: 999px; background: #f8fafc; color: #475569; }
    .reservasi-detail__status--confirmed,
    .reservasi-detail__status--completed { border-color: #86efac; background: #ecfdf5; color: #047857; }
    .reservasi-detail__status--waiting { border-color: #fcd34d; background: #fffbeb; color: #92400e; }

    .reservasi-detail__layout { display: grid; gap: 1rem; }

    .reservasi-detail__card {
        min-width: 0;
        padding: clamp(1rem, 3cqi, 1.5rem);
        border: 1px solid #dbe3ec;
        border-radius: .875rem;
        background: #fff;
    }

    .reservasi-detail h2 {
        margin-bottom: .875rem;
        font-size: 1rem;
        font-weight: 700;
    }

    .reservasi-detail dl {
        display: grid;
        gap: .75rem 1rem;
        margin: 0;
    }

    .reservasi-detail dt,
    .reservasi-detail__muted {
        color: #475569;
        font-size: .8125rem;
    }

    .reservasi-detail dd {
        margin: .2rem 0 0;
        overflow-wrap: anywhere;
        font-size: .875rem;
        font-weight: 650;
    }

    .reservasi-detail dd.reservasi-detail__muted {
        color: #475569;
        font-size: .75rem;
        font-weight: 400;
    }

    .reservasi-detail__schedule-info > div:first-child { grid-column: 1 / -1; }

    .reservasi-detail__reschedule { scroll-margin-top: 6rem; }

    .reservasi-detail__reschedule label {
        display: block;
        margin-bottom: .375rem;
        font-size: .875rem;
        font-weight: 650;
    }

    .reservasi-detail__reschedule select {
        width: 100%;
        min-height: 2.75rem;
        padding: .5rem .75rem;
        border: 1px solid #cbd5e1;
        border-radius: .5rem;
        background: #fff;
        color: #0f172a;
        font-size: .875rem;
        appearance: auto;
    }

    .reservasi-detail__reschedule select[aria-invalid="true"] { border-color: #e11d48; }
    .reservasi-detail__reschedule-error { margin-top: .375rem; color: #be123c; font-size: .8125rem; }

    .reservasi-detail__form-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .75rem 1rem;
        margin-top: .875rem;
    }

    .reservasi-detail__button {
        min-height: 2.75rem;
        padding: .5rem .875rem;
        border: 1px solid #00685f;
        border-radius: .5rem;
        background: #00685f;
        color: #fff;
        font-size: .875rem;
        font-weight: 650;
    }

    .reservasi-detail__button:hover { background: #115e59; }

    .reservasi-detail__button--cancel {
        border-color: #fecdd3;
        background: #fff;
        color: #be123c;
    }

    .reservasi-detail__button--cancel:hover { background: #fff1f2; }

    .reservasi-detail__notice {
        margin-bottom: 1rem;
        padding: .75rem 1rem;
        border: 1px solid #a7f3d0;
        border-radius: .625rem;
        background: #ecfdf5;
        color: #065f46;
        font-size: .875rem;
    }

    .reservasi-detail__notice--error { border-color: #fecdd3; background: #fff1f2; color: #9f1239; }
    .reservasi-detail__notice ul { margin: .4rem 0 0; padding-left: 1.125rem; list-style: disc; }

    .reservasi-detail__unavailable {
        padding: .75rem 1rem;
        border-radius: .5rem;
        background: #f1f5f9;
        color: #334155;
        font-size: .875rem;
    }

    .reservasi-detail__booking-actions {
        display: flex;
        justify-content: flex-end;
        margin-top: 1rem;
    }

    .reservasi-detail :is(a, button, select):focus-visible {
        outline: 2px solid #0f766e;
        outline-offset: 2px;
    }

    @container reservasi-detail (min-width: 27rem) {
        .reservasi-detail dl { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @container reservasi-detail (min-width: 45rem) {
        .reservasi-detail__layout { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .reservasi-detail__reschedule { grid-column: 1 / -1; }
    }
</style>
@endpush

@section('content')
@php
    $balita = $reservasi->balita;
    $wali = $reservasi->orangTua;
    $jadwal = $reservasi->jadwal;
    $tenggat = $reservasi->batas_reschedule;
    $canReschedule = $reservasi->canReschedule();
    [$statusLabel, $statusClass] = match ($reservasi->status) {
        'dikonfirmasi' => ['Dikonfirmasi', 'reservasi-detail__status--confirmed'],
        'selesai' => ['Selesai', 'reservasi-detail__status--completed'],
        'dibatalkan' => ['Dibatalkan', ''],
        default => ['Menunggu', 'reservasi-detail__status--waiting'],
    };
@endphp
<div class="reservasi-detail">
    <a href="{{ route('reservasi.index') }}" class="reservasi-detail__back">Kembali ke daftar reservasi</a>

    <header class="reservasi-detail__heading">
        <h1>Detail Reservasi Posyandu</h1>
        <div class="reservasi-detail__meta">
            <span class="reservasi-detail__ticket">RES-{{ str_pad($reservasi->id, 5, '0', STR_PAD_LEFT) }}</span>
            <span class="reservasi-detail__status {{ $statusClass }}">{{ $statusLabel }}</span>
        </div>
    </header>

    @if(session('success'))
        <p role="status" class="reservasi-detail__notice">{{ session('success') }}</p>
    @endif

    @if($errors->any())
        <div role="alert" class="reservasi-detail__notice reservasi-detail__notice--error">
            <strong>Perubahan gagal disimpan</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="reservasi-detail__layout">
        <section aria-labelledby="reservasi-jadwal" class="reservasi-detail__card">
            <h2 id="reservasi-jadwal">Jadwal kunjungan</h2>
            <dl class="reservasi-detail__schedule-info">
                <div><dt>Agenda Posyandu</dt><dd>{{ $jadwal?->judul ?? '—' }}</dd></div>
                <div><dt>Tanggal</dt><dd>{{ $jadwal?->date?->locale('id')->translatedFormat('l, d M Y') ?? '—' }}</dd></div>
                <div><dt>Jam mulai</dt><dd>{{ $jadwal?->hour ? substr($jadwal->hour, 0, 5) . ' WIB' : '—' }}</dd></div>
                <div><dt>Lokasi</dt><dd>{{ $jadwal?->location ?? '—' }}</dd></div>
                <div>
                    <dt>Batas ubah jadwal</dt>
                    @if($tenggat)
                        <dd><time datetime="{{ $tenggat->toIso8601String() }}">{{ $tenggat->format('d M Y, H:i') }} WIB</time></dd>
                    @else
                        <dd>—</dd>
                    @endif
                </div>
            </dl>
        </section>

        <section aria-labelledby="reservasi-identitas" class="reservasi-detail__card">
            <h2 id="reservasi-identitas">Identitas balita dan wali</h2>
            <dl>
                <div><dt>Nama balita</dt><dd>{{ $balita?->name ?? '—' }}</dd></div>
                <div><dt>Kode QR</dt><dd>{{ $balita?->qr_code ?? '—' }}</dd></div>
                <div><dt>Tanggal lahir</dt><dd>{{ $balita?->birth_date?->format('d M Y') ?? '—' }}</dd></div>
                <div>
                    <dt>Jenis kelamin</dt>
                    <dd>{{ match ($balita?->jenis_kelamin) { 'L' => 'Laki-laki', 'P' => 'Perempuan', default => '—' } }}</dd>
                </div>
                <div>
                    <dt>Orang tua / wali</dt>
                    <dd>{{ $wali?->name ?? '—' }}</dd>
                    @if($wali?->nik)
                        <dd class="reservasi-detail__muted">NIK {{ $wali->nik }}</dd>
                    @endif
                </div>
            </dl>
        </section>

        <section id="reschedule-box" aria-labelledby="reservasi-ubah-jadwal" class="reservasi-detail__card reservasi-detail__reschedule">
            <h2 id="reservasi-ubah-jadwal">Ubah jadwal kunjungan</h2>

            @if($canReschedule)
                <form method="POST" action="{{ route('reservasi.reschedule', $reservasi) }}">
                    @csrf
                    @method('PATCH')
                    <label for="new_jadwal_id">Jadwal baru</label>
                    <select name="new_jadwal_id" id="new_jadwal_id" required
                        @error('new_jadwal_id') aria-invalid="true" aria-describedby="reservasi-jadwal-error" @enderror>
                        <option value="">Pilih jadwal baru</option>
                        @foreach($availableJadwal as $alternatif)
                            @php($sisaKuota = $alternatif->sisa_kuota)
                            <option value="{{ $alternatif->id }}" @disabled($sisaKuota <= 0) @selected(old('new_jadwal_id') == $alternatif->id)>
                                {{ $alternatif->judul }}, {{ $alternatif->date?->format('d M Y') }}, {{ substr($alternatif->hour, 0, 5) }} WIB
                                @if($sisaKuota > 0) ({{ $sisaKuota }} slot tersedia) @else (Penuh) @endif
                            </option>
                        @endforeach
                    </select>
                    @error('new_jadwal_id')
                        <p id="reservasi-jadwal-error" class="reservasi-detail__reschedule-error">{{ $message }}</p>
                    @enderror
                    <div class="reservasi-detail__form-actions">
                        <p class="reservasi-detail__muted">Slot awal tetap tersimpan jika jadwal baru penuh.</p>
                        <button type="submit" class="reservasi-detail__button">Konfirmasi ubah jadwal</button>
                    </div>
                </form>
            @else
                <p class="reservasi-detail__unavailable">
                    @if($reservasi->status === 'selesai')
                        Reservasi ini sudah selesai.
                    @elseif($reservasi->status === 'dibatalkan')
                        Reservasi ini sudah dibatalkan.
                    @else
                        Jadwal tidak dapat diubah karena batas waktu H-1 sudah lewat.
                    @endif
                </p>
            @endif
        </section>
    </div>

    @if($reservasi->status !== 'dibatalkan' && $reservasi->status !== 'selesai')
        <form method="POST" action="{{ route('reservasi.cancel', $reservasi) }}" class="reservasi-detail__booking-actions"
            onsubmit="return confirm('Apakah Anda yakin ingin membatalkan reservasi ini? Slot kuota akan dilepaskan.')">
            @csrf
            @method('PATCH')
            <button type="submit" class="reservasi-detail__button reservasi-detail__button--cancel">Batalkan reservasi</button>
        </form>
    @endif
</div>
@endsection
