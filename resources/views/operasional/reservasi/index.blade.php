@extends('layouts.app')

@section('title', 'Daftar Reservasi Kunjungan Posyandu')

@push('styles')
<style>
    .reservasi-list {
        container: reservasi-list / inline-size;
        min-width: 0;
        border: 1px solid #dbe3ec;
        border-radius: 1rem;
        background: #fff;
        color: #0f172a;
    }

    .reservasi-list__header {
        padding: clamp(1rem, 2vw, 1.5rem);
        border-bottom: 1px solid #e2e8f0;
    }

    .reservasi-list__heading {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .5rem .75rem;
        margin-bottom: 1rem;
    }

    .reservasi-list__heading h2 {
        font-size: 1.125rem;
        font-weight: 750;
        letter-spacing: -.015em;
    }

    .reservasi-list__total {
        border-radius: .375rem;
        padding: .2rem .45rem;
        background: #f1f5f9;
        color: #475569;
        font-size: .75rem;
        font-weight: 600;
    }

    .reservasi-list__filters {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .625rem;
    }

    .reservasi-list__filters :is(select, input[type="search"]),
    .reservasi-list__apply {
        min-height: 2.625rem;
        padding: .5rem .75rem;
        border: 1px solid #cbd5e1;
        border-radius: .5rem;
        background: #fff;
        color: #0f172a;
        font-size: .875rem;
    }

    .reservasi-list__filters select {
        max-width: 100%;
        appearance: auto;
    }

    .reservasi-list__filters input[type="search"] {
        flex: 1 1 14rem;
        min-width: 0;
        max-width: 20rem;
    }

    .reservasi-list__apply {
        border-color: #00685f;
        background: #00685f;
        color: #fff;
        font-weight: 650;
    }

    .reservasi-list__apply:hover { background: #115e59; }
    .reservasi-list__reset { color: #0f766e; font-size: .8125rem; font-weight: 600; }

    .reservasi-list :is(a, button, input, select):focus-visible {
        outline: 2px solid #0f766e;
        outline-offset: 2px;
    }

    .reservasi-list table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        font-size: .875rem;
    }

    .reservasi-list thead {
        background: #f8fafc;
        color: #475569;
        font-size: .75rem;
        font-weight: 650;
    }

    .reservasi-list th,
    .reservasi-list td {
        border-bottom: 1px solid #e2e8f0;
        padding: .75rem clamp(.65rem, 1.45cqi, 1.25rem);
        vertical-align: top;
    }

    .reservasi-list tbody tr:last-child td { border-bottom: 0; }
    .reservasi-list tbody tr:hover { background: #f8fafc; }

    .reservasi-list__mobile-label { display: none; }
    .reservasi-list__primary { display: block; overflow-wrap: anywhere; font-weight: 650; }

    .reservasi-list__secondary {
        display: block;
        margin-top: .2rem;
        overflow-wrap: anywhere;
        color: #475569;
        font-size: .75rem;
    }

    .reservasi-list__code { font-family: ui-monospace, monospace; }

    .reservasi-list__status {
        display: inline-block;
        padding: .2rem .5rem;
        border-radius: .375rem;
        background: #e2e8f0;
        color: #334155;
        font-size: .75rem;
        font-weight: 650;
    }

    .reservasi-list__status--confirmed { background: #d1fae5; color: #065f46; }
    .reservasi-list__status--waiting { background: #fef3c7; color: #92400e; }
    .reservasi-list__status--completed { background: #dbeafe; color: #1e40af; }

    .reservasi-list__actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .3rem .5rem;
    }

    .reservasi-list__actions :is(a, button) {
        display: inline-flex;
        min-height: 2rem;
        align-items: center;
        padding: .25rem .5rem;
        border: 1px solid transparent;
        border-radius: .375rem;
        color: #115e59;
        font-size: .75rem;
        font-weight: 650;
        line-height: 1.25;
        white-space: nowrap;
    }

    .reservasi-list__actions .reservasi-list__detail { border-color: #cbd5e1; background: #fff; }
    .reservasi-list__actions button { color: #be123c; }
    .reservasi-list__actions :is(a, button):hover { background: #f1f5f9; }
    .reservasi-list__actions button:hover { background: #fff1f2; }

    .reservasi-list td.reservasi-list__empty {
        padding: 2rem 1rem;
        text-align: center;
        color: #475569;
    }

    .reservasi-list__pagination { padding: 1rem; border-top: 1px solid #e2e8f0; }

    @container reservasi-list (max-width: 51rem) {
        .reservasi-list :is(table, tbody) { display: block; }

        .reservasi-list thead {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip-path: inset(50%);
            white-space: nowrap;
        }

        .reservasi-list tbody { padding: .75rem; }

        .reservasi-list tbody tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .75rem;
            padding: .875rem;
            border: 1px solid #e2e8f0;
            border-radius: .625rem;
        }

        .reservasi-list tbody tr + tr { margin-top: .625rem; }
        .reservasi-list td { display: block; padding: 0; border: 0; }

        .reservasi-list__mobile-label {
            display: block;
            margin-bottom: .2rem;
            color: #475569;
            font-size: .75rem;
        }

        .reservasi-list :is(.reservasi-list__schedule, .reservasi-list__action-cell, .reservasi-list__empty) { grid-column: 1 / -1; }
        .reservasi-list td.reservasi-list__action-cell { padding-top: .65rem; border-top: 1px solid #e2e8f0; }
        .reservasi-list__actions :is(a, button) { min-height: 2.625rem; }
    }

    @container reservasi-list (max-width: 25rem) {
        .reservasi-list__filters select { width: 100%; }
        .reservasi-list__filters input[type="search"] { flex-basis: 100%; max-width: none; }
    }
</style>
@endpush

@section('content')
<div class="space-y-6">
    <!-- Breadcrumbs -->
    <div class="flex items-center gap-2 text-xs font-medium text-slate-400">
        <a href="{{ route('jadwal.index') }}" class="hover:text-slate-600">Jadwal & Rujukan</a>
        <span>/</span>
        <span class="text-slate-700 font-semibold">Reservasi Kunjungan</span>
    </div>

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#0B1C30] tracking-tight">Reservasi Kunjungan Posyandu</h1>
            <p class="text-xs sm:text-sm text-[#6D7A77] mt-1">
                {{ $isWarga ? 'Kelola pendaftaran kunjungan balita Anda pada agenda Posyandu mendatang.' : 'Kelola dan pantau seluruh pendaftaran kuota kunjungan warga.' }}
            </p>
        </div>

        <div>
            <a href="{{ route('reservasi.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#00685F] hover:bg-teal-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-md transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Buat Reservasi Baru</span>
            </a>
        </div>
    </div>

    <!-- Subnavigation Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200 text-xs font-semibold text-slate-500 pb-px">
        <a href="{{ route('jadwal.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-xl hover:text-slate-700 hover:bg-slate-50 transition-colors">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <span>Kalender & Agenda</span>
        </a>

        @can('viewAny', App\Models\Presensi::class)
        <a href="{{ route('presensi.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-xl hover:text-slate-700 hover:bg-slate-50 transition-colors">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>Presensi & Antrean Hari Ini</span>
        </a>
        @endcan

        <a href="{{ route('reservasi.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-xl text-[#00685F] font-bold border-b-2 border-[#00685F] bg-white transition-colors">
            <svg class="w-4 h-4 text-[#00685F]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            <span>Reservasi Kunjungan</span>
        </a>

        @can('viewAny', App\Models\SuratRujukan::class)
        <a href="{{ route('rujukan.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-xl hover:text-slate-700 hover:bg-slate-50 transition-colors">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <span>Surat Rujukan</span>
        </a>
        @endcan
    </div>

    <!-- Flash Notifications -->
    @if(session('success'))
    <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-xs sm:text-sm flex items-center justify-between">
        <div class="flex items-center gap-2">
            <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold">&times;</button>
    </div>
    @endif

    <section class="reservasi-list" aria-labelledby="reservasiListHeading">
        <header class="reservasi-list__header">
            <div class="reservasi-list__heading">
                <h2 id="reservasiListHeading">Daftar Reservasi Kunjungan</h2>
                <span class="reservasi-list__total">{{ $reservasiList->total() }} reservasi</span>
            </div>

            <form method="GET" action="{{ route('reservasi.index') }}" class="reservasi-list__filters">
                @isset($filters['jadwal_id'])
                    <input type="hidden" name="jadwal_id" value="{{ $filters['jadwal_id'] }}">
                @endisset
                <select name="status" aria-label="Filter status reservasi" onchange="this.form.requestSubmit()">
                    <option value="">Semua status</option>
                    <option value="dikonfirmasi" @selected(($filters['status'] ?? null) === 'dikonfirmasi')>Dikonfirmasi</option>
                    <option value="menunggu" @selected(($filters['status'] ?? null) === 'menunggu')>Menunggu</option>
                    <option value="selesai" @selected(($filters['status'] ?? null) === 'selesai')>Selesai</option>
                    <option value="dibatalkan" @selected(($filters['status'] ?? null) === 'dibatalkan')>Dibatalkan</option>
                </select>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" aria-label="Cari nama balita atau kode QR" placeholder="Nama balita atau kode QR">
                <button type="submit" class="reservasi-list__apply">Filter</button>
                @if($filters)
                    <a href="{{ route('reservasi.index') }}" class="reservasi-list__reset">Reset filter</a>
                @endif
            </form>
        </header>

        <table role="table" aria-labelledby="reservasiListHeading">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader">Balita</th>
                    <th scope="col" role="columnheader">Jadwal dan lokasi</th>
                    <th scope="col" role="columnheader">Orang tua / wali</th>
                    <th scope="col" role="columnheader">Batas ubah jadwal</th>
                    <th scope="col" role="columnheader">Status</th>
                    <th scope="col" role="columnheader">Aksi</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @forelse($reservasiList as $res)
                    @php
                        [$statusLabel, $statusClass] = match ($res->status) {
                            'dikonfirmasi' => ['Dikonfirmasi', 'reservasi-list__status--confirmed'],
                            'menunggu' => ['Menunggu', 'reservasi-list__status--waiting'],
                            'selesai' => ['Selesai', 'reservasi-list__status--completed'],
                            default => ['Dibatalkan', ''],
                        };
                    @endphp
                    <tr role="row">
                        <td role="cell">
                            <span aria-hidden="true" class="reservasi-list__mobile-label">Balita</span>
                            <span class="reservasi-list__primary">{{ $res->balita?->name ?? '—' }}</span>
                            <span class="reservasi-list__secondary reservasi-list__code">{{ $res->balita?->qr_code ?? '—' }}</span>
                        </td>
                        <td role="cell" class="reservasi-list__schedule">
                            <span aria-hidden="true" class="reservasi-list__mobile-label">Jadwal dan lokasi</span>
                            <span class="reservasi-list__primary">{{ $res->jadwal?->judul ?? '—' }}</span>
                            @if($res->jadwal)
                                <span class="reservasi-list__secondary">
                                    {{ $res->jadwal->date?->format('d M Y') ?? '—' }}
                                    @if($res->jadwal->hour) · {{ substr($res->jadwal->hour, 0, 5) }} WIB @endif
                                </span>
                                <span class="reservasi-list__secondary">{{ $res->jadwal->location ?? '—' }}</span>
                            @endif
                        </td>
                        <td role="cell">
                            <span aria-hidden="true" class="reservasi-list__mobile-label">Orang tua / wali</span>
                            <span class="reservasi-list__primary">{{ $res->orangTua?->name ?? '—' }}</span>
                            <span class="reservasi-list__secondary reservasi-list__code">{{ $res->orangTua?->nik ?? '—' }}</span>
                        </td>
                        <td role="cell">
                            <span aria-hidden="true" class="reservasi-list__mobile-label">Batas ubah jadwal</span>
                            @if($res->batas_reschedule)
                                <time datetime="{{ $res->batas_reschedule->toIso8601String() }}">{{ $res->batas_reschedule->format('d M Y, H:i') }}</time>
                                @if(now()->gt($res->batas_reschedule))
                                    <span class="reservasi-list__secondary">Sudah lewat</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td role="cell">
                            <span aria-hidden="true" class="reservasi-list__mobile-label">Status</span>
                            <span class="reservasi-list__status {{ $statusClass }}">{{ $statusLabel }}</span>
                        </td>
                        <td role="cell" class="reservasi-list__action-cell">
                            <div class="reservasi-list__actions">
                                <a href="{{ route('reservasi.show', $res) }}" class="reservasi-list__detail">Detail</a>
                                @if($res->canReschedule())
                                    <a href="{{ route('reservasi.show', $res) }}#reschedule-box">Ubah jadwal</a>
                                @endif
                                @if($res->status !== 'dibatalkan' && $res->status !== 'selesai')
                                    <form method="POST" action="{{ route('reservasi.cancel', ['reservasi' => $res] + $filters) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan reservasi ini?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit">Batalkan</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr role="row">
                        <td colspan="6" role="cell" class="reservasi-list__empty">
                            @if($filters)
                                <p>Tidak ada reservasi yang cocok dengan filter.</p>
                            @else
                                <p>Belum ada reservasi kunjungan yang terdaftar.</p>
                                <a href="{{ route('reservasi.create') }}" class="reservasi-list__reset">Buat reservasi baru</a>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($reservasiList->hasPages())
            <div class="reservasi-list__pagination">
                {{ $reservasiList->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
