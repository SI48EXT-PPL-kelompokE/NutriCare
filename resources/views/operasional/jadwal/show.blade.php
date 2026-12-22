@extends('layouts.app')

@section('title', 'Detail Jadwal Posyandu - ' . $jadwal->judul)

@push('styles')
<style>
    .jadwal-detail__status {
        display: inline-flex;
        align-items: center;
        min-height: 1.75rem;
        padding: .25rem .7rem;
        border: 1px solid #86efac;
        border-radius: 999px;
        background: #ecfdf5;
        color: #047857;
        font-size: .75rem;
        font-weight: 600;
        line-height: 1.2;
    }
    .jadwal-detail__status--cancelled { border-color: #cbd5e1; background: #f8fafc; color: #475569; }
    .jadwal-detail__status--full { border-color: #fcd34d; background: #fffbeb; color: #92400e; }

    .jadwal-detail__actions { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; }
    .jadwal-detail__button {
        display: inline-flex;
        box-sizing: border-box;
        min-height: 2.75rem;
        align-items: center;
        justify-content: center;
        gap: .5rem;
        padding: .625rem 1rem;
        border: 1px solid #cbd5e1;
        border-radius: .625rem;
        background: #fff;
        color: #334155;
        font-size: .875rem;
        font-weight: 600;
        line-height: 1.25;
        text-decoration: none;
        white-space: nowrap;
    }
    .jadwal-detail__button:hover { border-color: #94a3b8; background: #f8fafc; }
    .jadwal-detail__button--primary { border-color: #008f82; background: #008f82; color: #fff; }
    .jadwal-detail__button--primary:hover { border-color: #00776d; background: #00776d; }
    .jadwal-detail__button:focus-visible { outline: 2px solid #0f766e; outline-offset: 2px; }
    @media (max-width: 35rem) { .jadwal-detail__button { width: 100%; } }
</style>
@endpush

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Breadcrumbs -->
    <div class="flex items-center gap-2 text-xs font-medium text-slate-400">
        <a href="{{ route('jadwal.index') }}" class="hover:text-slate-600">Jadwal & Rujukan</a>
        <span>/</span>
        <a href="{{ route('jadwal.index') }}" class="hover:text-slate-600">Kalender & Agenda</a>
        <span>/</span>
        <span class="text-slate-700 font-semibold">{{ $jadwal->judul }}</span>
    </div>

    @if(!$canViewParticipants)
    @php
        $slotTerpakai = $jadwal->occupiedSlots();
        $sisaSlot = max(0, $jadwal->kuota_jadwal - $slotTerpakai);
    @endphp
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-6 sm:px-8">
            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                <span class="text-slate-500">Jadwal #{{ $jadwal->id }}</span>
                <span class="text-slate-300">•</span>
                <span class="jadwal-detail__status {{ $jadwal->status === 'dibatalkan' ? 'jadwal-detail__status--cancelled' : '' }}">
                    {{ $jadwal->status === 'aktif' ? 'Aktif' : ($jadwal->status === 'selesai' ? 'Selesai' : 'Dibatalkan') }}
                </span>
                @if($jadwal->status === 'aktif' && $sisaSlot === 0)
                    <span class="jadwal-detail__status jadwal-detail__status--full">Kuota penuh</span>
                @endif
            </div>
            <h1 class="mt-3 text-2xl font-bold leading-tight tracking-tight text-slate-900 sm:text-3xl">{{ $jadwal->judul }}</h1>
        </div>

        <div class="grid lg:grid-cols-[minmax(0,1fr)_minmax(17rem,20rem)]">
            <div class="px-6 py-6 sm:px-8">
                <h2 class="text-sm font-semibold text-slate-900">Informasi kegiatan</h2>
                <dl class="mt-5 grid gap-x-8 gap-y-6 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Tanggal</dt>
                        <dd class="mt-1 text-base font-semibold text-slate-900">{{ $jadwal->date?->translatedFormat('l, d F Y') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Waktu</dt>
                        <dd class="mt-1 text-base font-semibold text-slate-900">{{ substr($jadwal->hour, 0, 5) }}–{{ substr($jadwal->jam_selesai, 0, 5) }} WIB</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Lokasi</dt>
                        <dd class="mt-1 break-words text-sm font-medium leading-6 text-slate-900">{{ $jadwal->location }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Tenaga kesehatan</dt>
                        <dd class="mt-1 text-sm font-medium leading-6 text-slate-900">{{ $jadwal->penanggungJawab?->name ?? 'Belum ditentukan' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="border-t border-slate-200 bg-slate-50 px-6 py-6 sm:px-8 lg:border-l lg:border-t-0">
                <h2 class="text-sm font-semibold text-slate-900">Ketersediaan tempat</h2>
                <p class="mt-4 text-2xl font-bold text-slate-900">{{ $slotTerpakai }} / {{ $jadwal->kuota_jadwal }}</p>
                <p class="mt-1 text-sm text-slate-600">slot balita terisi</p>
                <div class="mt-5 h-2 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="Slot terpakai" aria-valuenow="{{ min($slotTerpakai, $jadwal->kuota_jadwal) }}" aria-valuemin="0" aria-valuemax="{{ $jadwal->kuota_jadwal }}">
                    <div class="h-full rounded-full bg-teal-700" style="width: {{ $jadwal->kuota_jadwal > 0 ? min(100, round($slotTerpakai / $jadwal->kuota_jadwal * 100)) : 0 }}%"></div>
                </div>
                <p class="mt-4 text-sm font-medium {{ $sisaSlot === 0 ? 'text-amber-800' : 'text-teal-800' }}">
                    {{ $sisaSlot === 0 ? 'Kuota penuh' : $sisaSlot.' slot masih tersedia' }}
                </p>
                <p class="mt-2 text-xs text-slate-500">{{ $jadwal->reservasi_count }} reservasi terdaftar</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-6 py-4 sm:px-8">
            <div class="jadwal-detail__actions">
                <a href="{{ route('jadwal.index') }}" class="jadwal-detail__button"><span aria-hidden="true">&larr;</span> Kembali ke kalender</a>
                <a href="{{ route('reservasi.index') }}" class="jadwal-detail__button">Lihat reservasi saya</a>
            </div>
            @if(auth()->user()?->role?->name_role === 'Warga / Orang Tua' && $jadwal->status === 'aktif' && $jadwal->ends_at?->isFuture() && $sisaSlot > 0)
                @can('create', App\Models\Reservasi::class)
                    <a href="{{ route('reservasi.create', ['jadwal_id' => $jadwal->id]) }}" class="jadwal-detail__button jadwal-detail__button--primary">Reservasi jadwal ini</a>
                @endcan
            @endif
        </div>
    </section>
    @else
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
        <div>
            <div class="flex items-center gap-2">
                <span class="font-bold text-xs px-2.5 py-1 rounded-lg bg-teal-50 text-teal-800 border border-teal-200">ID: #{{ $jadwal->id }}</span>
                @if($jadwal->status === 'aktif')
                    <span class="jadwal-detail__status">Aktif</span>
                @else
                    <span class="jadwal-detail__status {{ $jadwal->status === 'dibatalkan' ? 'jadwal-detail__status--cancelled' : '' }}">{{ $jadwal->status === 'selesai' ? 'Selesai' : 'Dibatalkan' }}</span>
                @endif
            </div>
            <h1 class="text-2xl font-extrabold text-[#0B1C30] tracking-tight mt-2">{{ $jadwal->judul }}</h1>
            <p class="text-xs text-[#6D7A77]">Informasi kegiatan Posyandu dan tenaga kesehatan penanggung jawab.</p>
        </div>

        <div class="flex items-center gap-2">
            @if($canViewParticipants)
            <a href="{{ route('presensi.index', ['jadwal_id' => $jadwal->id]) }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-teal-50 text-[#00685F] text-xs font-bold hover:bg-teal-100 border border-teal-200 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Buka Presensi QR</span>
            </a>
            @endif

            @can('update', $jadwal)
            <a href="{{ route('jadwal.edit', $jadwal) }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#00685F] text-white text-xs font-bold hover:bg-[#00524B] shadow-xs transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                <span>Ubah Jadwal</span>
            </a>
            @endcan
        </div>
    </div>

    <!-- Summary Details Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <!-- Tanggal & Waktu -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Tanggal & Waktu</span>
            <div class="text-sm font-extrabold text-[#0B1C30]">{{ $jadwal->date ? $jadwal->date->format('d F Y') : '-' }}</div>
            <div class="text-xs text-[#00685F] font-semibold">{{ substr($jadwal->hour, 0, 5) }} - {{ substr($jadwal->jam_selesai, 0, 5) }} WIB</div>
        </div>

        <!-- Lokasi -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Lokasi Pelaksanaan</span>
            <div class="text-sm font-bold text-[#0B1C30] truncate">{{ $jadwal->location }}</div>
            <div class="text-xs text-slate-400 font-medium">Posyandu Wilayah</div>
        </div>

        <!-- Nakes -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Nakes Penanggung Jawab</span>
            <div class="text-sm font-bold text-[#0B1C30] truncate">{{ $jadwal->penanggungJawab?->name ?? 'Belum ditentukan' }}</div>
            <div class="text-xs text-slate-400 font-medium">{{ $jadwal->penanggungJawab?->nip ? 'NIP: ' . $jadwal->penanggungJawab->nip : 'Tenaga Medis' }}</div>
        </div>

        <!-- Kuota & Reservasi -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Kapasitas Kuota</span>
            <div class="text-sm font-extrabold text-[#0B1C30]">{{ $jadwal->kuota_jadwal }} <span class="text-xs font-normal text-slate-400">kuota balita</span></div>
            <div class="text-xs text-slate-400 font-medium">{{ $jadwal->reservasi_count }} reservasi terdaftar</div>
        </div>
    </div>

    <!-- Table Balita Terdaftar & Kehadiran -->
    @if($canViewParticipants)
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-2">
            <div>
                <h2 class="text-base font-bold text-[#0B1C30]">Balita Terdaftar & Kehadiran</h2>
                <p class="text-xs text-slate-500 mt-0.5">Daftar balita yang telah reservasi dan status presensi pada jadwal ini.</p>
            </div>
            <div class="text-xs text-slate-500">
                Total Presensi: <strong class="text-slate-800">{{ $jadwal->presensi->count() }}</strong> balita
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                        <th class="py-3 px-3">Nama Balita</th>
                        <th class="py-3 px-3">Orang Tua / Wali</th>
                        <th class="py-3 px-3">Status Reservasi</th>
                        <th class="py-3 px-3">Batas Reschedule</th>
                        <th class="py-3 px-3 text-center">Kehadiran (Presensi)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($jadwal->reservasi as $res)
                    @php
                        $presensi = $jadwal->presensi->firstWhere('balita_id', $res->balita_id);
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3 px-3 font-bold text-slate-800">
                            {{ $res->balita?->name ?? 'Balita #' . $res->balita_id }}
                        </td>
                        <td class="py-3 px-3 text-slate-600">
                            {{ $res->orangTua?->name ?? '-' }}
                        </td>
                        <td class="py-3 px-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700">
                                {{ ucfirst($res->status) }}
                            </span>
                        </td>
                        <td class="py-3 px-3 text-slate-400 text-[11px]">
                            {{ $res->batas_reschedule ? $res->batas_reschedule->format('d M Y H:i') : '-' }}
                        </td>
                        <td class="py-3 px-3 text-center">
                            @if($presensi)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                    {{ ucfirst($presensi->presence_status) }}
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                    Belum Hadir
                                </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-slate-400 text-xs">
                            Belum ada reservasi atau kunjungan balita pada jadwal ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
    @endif
</div>
@endsection
