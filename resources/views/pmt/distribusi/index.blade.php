@extends('layouts.app')

@section('title', 'Riwayat Distribusi PMT - Logistik & BAST')

@section('content')
<div class="space-y-6">

    <!-- ============================================================== -->
    <!-- 3 KARTU RINGKASAN KPI DISTRIBUSI PMT                            -->
    <!-- ============================================================== -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

        <!-- Card 1: Total Paket Tersalurkan -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 flex items-start justify-between shadow-2xs">
            <div class="space-y-1.5">
                <span class="text-xs font-semibold text-slate-500 block">Total Paket PMT Tersalurkan</span>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold text-slate-900 tracking-tight">
                        {{ number_format($stats['total_paket_tersalurkan'], 0, ',', '.') }}
                    </span>
                    <span class="text-xs font-semibold text-slate-500">paket</span>
                </div>
                <span class="text-[11px] text-slate-400 block">
                    Dari <strong>{{ $stats['total_transaksi'] }}</strong> transaksi distribusi aktif
                </span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-teal-50 border border-teal-100 text-teal-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>

        <!-- Card 2: Tersalurkan Bulan Ini -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 flex items-start justify-between shadow-2xs">
            <div class="space-y-1.5">
                <span class="text-xs font-semibold text-slate-500 block">
                    Tersalurkan Bulan Ini ({{ now()->translatedFormat('M Y') }})
                </span>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold text-teal-700 tracking-tight">
                        {{ number_format($stats['tersalurkan_bulan_ini'], 0, ',', '.') }}
                    </span>
                    <span class="text-xs font-semibold text-slate-500">paket</span>
                </div>
                <span class="text-[11px] text-slate-400 block">
                    Stok gudang otomatis dipotong metode FEFO
                </span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
        </div>

        <!-- Card 3: Balita Penerima Manfaat -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 flex items-start justify-between shadow-2xs">
            <div class="space-y-1.5">
                <span class="text-xs font-semibold text-slate-500 block">Balita Penerima Manfaat</span>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold text-slate-900 tracking-tight">
                        {{ number_format($stats['balita_penerima_unik'], 0, ',', '.') }}
                    </span>
                    <span class="text-xs font-semibold text-slate-500">balita</span>
                </div>
                <span class="text-[11px] text-slate-400 block">
                    Terverifikasi QR Code &amp; Berita Acara (BAST)
                </span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-sky-50 border border-sky-100 text-sky-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
        </div>

    </div>

    <!-- ============================================================== -->
    <!-- TOOLBAR PENCARIAN, FILTER & TOMBOL CATAT DISTRIBUSI             -->
    <!-- ============================================================== -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 shadow-2xs">

        <x-search-form results="distribusi-table-results" :action="route('pmt.distribusi.index')" class="flex flex-wrap items-center gap-2.5 flex-1">
            <x-search-input :value="request('search')" placeholder="Cari nama balita, QR, NIK orang tua, atau paket..." wrapper-class="w-full sm:w-64 flex-1 min-w-[210px]" />

            <div class="w-full sm:w-48">
                <select name="paket_id" onchange="this.form.submit()" aria-label="Filter Paket PMT"
                        class="w-full px-3 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <option value="all">Semua Paket PMT</option>
                    @foreach ($allPakets as $p)
                        <option value="{{ $p->id }}" {{ (string) request('paket_id') === (string) $p->id ? 'selected' : '' }}>
                            {{ $p->nama_paket_pmt }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-40">
                <select name="status" onchange="this.form.submit()" aria-label="Filter Status Distribusi"
                        class="w-full px-3 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>Status (Semua)</option>
                    <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="dijadwalkan" {{ request('status') === 'dijadwalkan' ? 'selected' : '' }}>Dijadwalkan</option>
                    <option value="dibatalkan" {{ request('status') === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>

            @if (request()->anyFilled(['search']) || (request('paket_id') && request('paket_id') !== 'all') || (request('status') && request('status') !== 'all'))
                <a href="{{ route('pmt.distribusi.index') }}" class="px-3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition-colors">
                    Reset
                </a>
            @endif
        </x-search-form>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @can('access-module', ['distribusi_pmt', 'create'])
            <button type="button" id="btn-catat-distribusi" onclick="openCreateDistribusiModal()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#0f766e] hover:bg-[#0d6e60] text-white text-xs font-bold rounded-xl shadow-xs transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Catat Distribusi PMT</span>
            </button>
            @endcan
        </div>

    </div>

    <!-- Validation Error Banner -->
    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <div class="font-bold flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Transaksi distribusi PMT tidak dapat diproses:</span>
            </div>
            <ul class="list-disc list-inside pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- ============================================================== -->
    <!-- TABEL RIWAYAT DISTRIBUSI PMT (KF-32, KF-33, KF-34)              -->
    <!-- ============================================================== -->
    <x-table-card id="distribusi-table-results" aria-live="polite">

        <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                <h2 class="text-sm font-bold text-slate-800">Daftar Riwayat Distribusi PMT</h2>
            </div>
            <div class="flex items-center gap-2 text-[11px] font-medium text-slate-400">
                <span class="w-2 h-2 rounded-full bg-teal-500 inline-block"></span>
                <span>Terintegrasi Scan QR Balita, Stok FEFO &amp; BAST PDF</span>
            </div>
        </div>

        <x-data-table>
            <x-slot:head>
                <tr>
                    <th scope="col" class="py-3.5 px-6">BALITA PENERIMA &amp; QR</th>
                    <th scope="col" class="py-3.5 px-4">PAKET PMT &amp; JUMLAH</th>
                    <th scope="col" class="py-3.5 px-4">TANGGAL &amp; PETUGAS</th>
                    <th scope="col" class="py-3.5 px-4">BATCH FEFO TERPOTONG</th>
                    <th scope="col" class="py-3.5 px-4 text-center">STATUS &amp; BAST</th>
                    <th scope="col" class="py-3.5 px-6 text-right">AKSI</th>
                </tr>
            </x-slot:head>

            @forelse ($distribusis as $dist)
                @php
                    $bastNo = $distributionService->generateBastNumber($dist);
                @endphp
                <tr class="hover:bg-slate-50/80 transition-colors">

                    <!-- Kolom 1: Balita & Orang Tua -->
                    <td class="py-4 px-6">
                        <div class="space-y-1">
                            <a href="{{ route('pmt.distribusi.show', $dist) }}" class="font-bold text-slate-900 hover:text-teal-700 text-xs sm:text-sm block">
                                {{ $dist->balita?->name ?? 'Balita' }}
                            </a>
                            <span class="text-[11px] text-slate-500 block">
                                Wali: {{ $dist->balita?->orangTua?->name ?? '-' }}
                            </span>
                            @if ($dist->balita?->qr_code)
                                <span class="inline-block px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200/70 font-mono text-[10px] font-bold">
                                    {{ $dist->balita->qr_code }}
                                </span>
                            @endif
                        </div>
                    </td>

                    <!-- Kolom 2: Paket PMT & Jumlah -->
                    <td class="py-4 px-4">
                        <div class="space-y-1">
                            <span class="font-bold text-slate-800 text-xs sm:text-sm block">
                                {{ $dist->paket?->nama_paket_pmt ?? '-' }}
                            </span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-teal-50 text-teal-800 border border-teal-100 text-[11px] font-bold">
                                {{ number_format((float) $dist->jumlah, 0, ',', '.') }} {{ $dist->paket?->unit_type ?? 'paket' }}
                            </span>
                        </div>
                    </td>

                    <!-- Kolom 3: Tanggal & Petugas -->
                    <td class="py-4 px-4 text-xs">
                        <span class="font-bold text-slate-800 block">
                            {{ $dist->handover_date?->translatedFormat('d M Y') ?? '-' }}
                        </span>
                        <span class="text-[11px] text-slate-500 block">
                            {{ $dist->petugas?->name ?? 'Petugas' }}
                        </span>
                        <span class="text-[10px] font-mono text-slate-400 block mt-0.5">{{ $bastNo }}</span>
                    </td>

                    <!-- Kolom 4: Batch FEFO Terpotong -->
                    <td class="py-4 px-4">
                        @if ($dist->detailDistribusiStok->isNotEmpty())
                            <div class="flex flex-wrap gap-1 max-w-xs">
                                @foreach ($dist->detailDistribusiStok->take(3) as $det)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-medium">
                                        <strong class="font-mono">{{ $det->stok?->no_batch }}</strong>
                                        <span>({{ number_format((float) $det->jumlah_diambil, 0, ',', '.') }})</span>
                                    </span>
                                @endforeach
                                @if ($dist->detailDistribusiStok->count() > 3)
                                    <span class="text-[10px] text-slate-400 font-semibold">+{{ $dist->detailDistribusiStok->count() - 3 }} batch</span>
                                @endif
                            </div>
                        @else
                            <span class="text-[11px] text-slate-400">&mdash;</span>
                        @endif
                    </td>

                    <!-- Kolom 5: Status & Indikator TTD -->
                    <td class="py-4 px-4 text-center">
                        <div class="space-y-1">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold {{ $dist->status === 'selesai' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($dist->status === 'dijadwalkan' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-rose-50 text-rose-700 border border-rose-200') }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $dist->status === 'selesai' ? 'bg-emerald-500' : ($dist->status === 'dijadwalkan' ? 'bg-amber-500' : 'bg-rose-500') }}"></span>
                                {{ ucfirst($dist->status) }}
                            </span>
                            @if ($dist->signature_data)
                                <span class="block text-[10px] font-semibold text-teal-700">&#10003; TTD Digital Tersimpan</span>
                            @endif
                        </div>
                    </td>

                    <!-- Kolom 6: Aksi -->
                    <td class="py-4 px-6 text-right">
                        <div class="inline-flex items-center gap-1.5">
                            <a href="{{ route('pmt.distribusi.bast-pdf', $dist) }}"
                               target="_blank"
                               class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl border border-teal-200 bg-teal-50/70 hover:bg-teal-100 text-teal-800 font-bold text-[11px] transition-colors"
                               title="Cetak Berita Acara Serah Terima (BAST) PDF">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                </svg>
                                <span>BAST PDF</span>
                            </a>

                            <a href="{{ route('pmt.distribusi.show', $dist) }}"
                               class="px-2.5 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-[11px] transition-colors">
                                Detail
                            </a>

                            @can('access-module', ['distribusi_pmt', 'edit'])
                            <button type="button"
                                    data-id="{{ $dist->id }}"
                                    data-balita-id="{{ $dist->balita_id }}"
                                    data-paket-id="{{ $dist->paket_id }}"
                                    data-jumlah="{{ (float) $dist->jumlah }}"
                                    data-status="{{ $dist->status }}"
                                    data-handover-date="{{ $dist->handover_date?->format('Y-m-d') }}"
                                    data-catatan="{{ $dist->catatan ?? '' }}"
                                    onclick="openEditDistribusiFromBtn(this)"
                                    class="p-1.5 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                    title="Edit Distribusi">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </button>
                            @endcan

                            @can('access-module', ['distribusi_pmt', 'delete'])
                            <form method="POST" action="{{ route('pmt.distribusi.destroy', $dist) }}"
                                  onsubmit="return confirm('Hapus catatan distribusi untuk \'{{ $dist->balita?->name }}\'? Stok gudang yang terpotong akan dikembalikan otomatis.');"
                                  class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors" title="Hapus Distribusi">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </form>
                            @endcan
                        </div>
                    </td>

                </tr>
            @empty
                <tr>
                    <td colspan="6" class="py-12 text-center text-slate-400 text-xs">
                        Belum ada catatan distribusi PMT yang sesuai dengan filter.
                    </td>
                </tr>
            @endforelse
        </x-data-table>

        <x-pagination :paginator="$distribusis" label="catatan distribusi PMT" />

    </x-table-card>

</div>

<!-- ============================================================== -->
<!-- MODAL CATAT / EDIT DISTRIBUSI PMT (QR + FEFO + TTD CANVAS)      -->
<!-- ============================================================== -->
<div id="distribusiModalBackdrop" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 hidden overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-2xl w-full max-h-[92vh] flex flex-col overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 id="distModalTitle" class="text-base font-bold text-slate-900">Catat Distribusi PMT Baru</h2>
                <p class="text-[11px] text-slate-500">Scan QR kartu balita, validasi stok FEFO otomatis, dan tanda tangan BAST.</p>
            </div>
            <button type="button" onclick="closeDistribusiModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="distribusiModalForm" method="POST" action="{{ route('pmt.distribusi.store') }}" class="flex-1 overflow-y-auto p-6 space-y-5">
            @csrf
            <input type="hidden" name="_method" id="distModalMethod" value="POST">
            <input type="hidden" name="signature_data" id="distSignatureInput">

            <!-- Section 1: Scan QR Kartu Balita (KF-32) -->
            <div class="rounded-xl border border-teal-200/80 bg-teal-50/40 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-bold text-teal-900">1. Identifikasi Balita Penerima via Scan QR (KF-32)</span>
                    <button type="button" id="btnToggleDistQr" onclick="toggleDistribusiCamera()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-teal-50 border border-teal-300 text-teal-800 text-[11px] font-bold rounded-lg transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                        </svg>
                        <span>Aktifkan Kamera QR</span>
                    </button>
                </div>

                <!-- Area Kamera html5-qrcode -->
                <div id="distQrReaderWrapper" class="hidden rounded-xl overflow-hidden border border-slate-200 bg-slate-900">
                    <div id="dist-qr-reader" class="w-full"></div>
                </div>

                <!-- Input Kode QR Cepat -->
                <div class="flex items-center gap-2">
                    <input type="text" id="distQrInput"
                           placeholder="Scan / ketik kode QR balita (misal: BALITA-...) lalu klik Cari"
                           onkeydown="if(event.key === 'Enter'){ event.preventDefault(); lookupBalitaByQrCode(); }"
                           class="flex-1 px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-mono focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <button type="button" id="btnLookupQr" onclick="lookupBalitaByQrCode()"
                            class="px-3.5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl">
                        Verifikasi QR
                    </button>
                </div>

                <div id="distQrFeedback" class="hidden text-xs rounded-lg p-2.5"></div>

                <!-- Dropdown Pilihan Balita (Terisi otomatis dari Scan QR atau dipilih manual) -->
                <div>
                    <label for="distBalitaId" class="block text-xs font-bold text-slate-700 mb-1">Balita Penerima</label>
                    <select id="distBalitaId" name="balita_id" required onchange="triggerDistStockPreview()"
                            class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                        <option value="">-- Pindai QR atau Pilih Balita --</option>
                        @foreach ($balitas as $b)
                            <option value="{{ $b->id }}" data-age="{{ $b->age_months }}" data-qr="{{ $b->qr_code }}">
                                {{ $b->name }} ({{ $b->age_months }} bln &middot; Wali: {{ $b->orangTua?->name ?? '-' }} &middot; {{ $b->qr_code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Section 2: Paket PMT, Jumlah & Validasi Stok FEFO (KF-33) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="distPaketId" class="block text-xs font-bold text-slate-700 mb-1.5">Paket PMT</label>
                    <select id="distPaketId" name="paket_id" required onchange="triggerDistStockPreview()"
                            class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                        <option value="">-- Pilih Paket PMT Aktif --</option>
                        @foreach ($pakets as $p)
                            <option value="{{ $p->id }}">
                                {{ $p->nama_paket_pmt }} ({{ $p->min_age_target }}–{{ $p->max_age_target }} bln)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="distJumlah" class="block text-xs font-bold text-slate-700 mb-1.5">Jumlah Paket</label>
                    <input type="number" step="0.01" min="0.01" id="distJumlah" name="jumlah" value="1" required
                           oninput="triggerDistStockPreview()"
                           class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                </div>
            </div>

            <!-- Peringatan Usia & Pratinjau Stok FEFO -->
            <div id="distAgeWarningBox" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-medium"></div>

            <div id="distStockPreviewBox" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800">Validasi Ketersediaan Stok &amp; Alokasi FEFO (KF-33):</span>
                    <span id="distStockBadge" class="text-[11px] font-bold px-2 py-0.5 rounded bg-slate-200 text-slate-700">
                        Pilih paket &amp; jumlah
                    </span>
                </div>
                <div id="distStockPlanList" class="text-xs text-slate-500">
                    Sistem akan memvalidasi seluruh bahan komposisi paket terhadap stok aktif gudang sebelum distribusi disimpan.
                </div>
            </div>

            <!-- Section 3: Tanggal, Status & Catatan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="distHandoverDate" class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Serah Terima</label>
                    <input type="date" id="distHandoverDate" name="handover_date" required value="{{ now()->format('Y-m-d') }}"
                           class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                </div>
                <div>
                    <label for="distStatus" class="block text-xs font-bold text-slate-700 mb-1.5">Status Penyaluran</label>
                    <select id="distStatus" name="status" required
                            class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                        <option value="selesai" selected>Selesai (Diserahkan)</option>
                        <option value="dijadwalkan">Dijadwalkan</option>
                        <option value="dibatalkan">Dibatalkan</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="distCatatan" class="block text-xs font-bold text-slate-700 mb-1.5">Catatan Penyerahan (Opsional)</label>
                <textarea id="distCatatan" name="catatan" rows="2" placeholder="Contoh: Diterima langsung oleh ibu balita saat jadwal Posyandu."
                          class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-teal-600"></textarea>
            </div>

            <!-- Section 4: Tanda Tangan Digital Canvas (KF-34) -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold text-slate-700">Tanda Tangan Digital Penerima untuk BAST PDF (Opsional)</label>
                    <button type="button" onclick="clearModalSignature()" class="text-[11px] font-semibold text-rose-600 hover:underline">
                        Hapus TTD
                    </button>
                </div>
                <canvas id="modalSignatureCanvas" width="520" height="120"
                        class="w-full h-28 bg-white border-2 border-dashed border-slate-300 rounded-xl cursor-crosshair touch-none"></canvas>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeDistribusiModal()"
                        class="px-4 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-semibold text-xs rounded-xl">
                    Batal
                </button>
                <button type="submit" id="btnSubmitDistribusi"
                        class="px-5 py-2 bg-[#0f766e] hover:bg-[#0d6e60] text-white font-bold text-xs rounded-xl shadow-xs">
                    Simpan Distribusi PMT
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    let distQrScanner = null;
    let distCameraActive = false;

    // Signature Canvas Setup
    const modalCanvas = document.getElementById('modalSignatureCanvas');
    const modalCtx = modalCanvas ? modalCanvas.getContext('2d') : null;
    let modalDrawing = false;
    let modalHasStroke = false;

    if (modalCanvas && modalCtx) {
        modalCtx.strokeStyle = '#0f172a';
        modalCtx.lineWidth = 2.2;
        modalCtx.lineCap = 'round';
        modalCtx.lineJoin = 'round';

        const getPos = (e) => {
            const rect = modalCanvas.getBoundingClientRect();
            const sx = modalCanvas.width / rect.width;
            const sy = modalCanvas.height / rect.height;
            const cx = e.touches ? e.touches[0].clientX : e.clientX;
            const cy = e.touches ? e.touches[0].clientY : e.clientY;
            return { x: (cx - rect.left) * sx, y: (cy - rect.top) * sy };
        };

        const startDraw = (e) => {
            modalDrawing = true;
            modalHasStroke = true;
            const p = getPos(e);
            modalCtx.beginPath();
            modalCtx.moveTo(p.x, p.y);
            if (e.cancelable) e.preventDefault();
        };

        const moveDraw = (e) => {
            if (!modalDrawing) return;
            const p = getPos(e);
            modalCtx.lineTo(p.x, p.y);
            modalCtx.stroke();
            if (e.cancelable) e.preventDefault();
        };

        const stopDraw = () => {
            if (!modalDrawing) return;
            modalDrawing = false;
            if (modalHasStroke) {
                document.getElementById('distSignatureInput').value = modalCanvas.toDataURL('image/png');
            }
        };

        modalCanvas.addEventListener('mousedown', startDraw);
        modalCanvas.addEventListener('mousemove', moveDraw);
        window.addEventListener('mouseup', stopDraw);
        modalCanvas.addEventListener('touchstart', startDraw, { passive: false });
        modalCanvas.addEventListener('touchmove', moveDraw, { passive: false });
        window.addEventListener('touchend', stopDraw);
    }

    function clearModalSignature() {
        if (modalCanvas && modalCtx) {
            modalCtx.clearRect(0, 0, modalCanvas.width, modalCanvas.height);
        }
        document.getElementById('distSignatureInput').value = '';
        modalHasStroke = false;
    }

    function openCreateDistribusiModal() {
        document.getElementById('distModalTitle').textContent = 'Catat Distribusi PMT Baru';
        document.getElementById('distribusiModalForm').action = "{{ route('pmt.distribusi.store') }}";
        document.getElementById('distModalMethod').value = 'POST';
        document.getElementById('distQrInput').value = '';
        document.getElementById('distQrFeedback').classList.add('hidden');
        document.getElementById('distBalitaId').value = '';
        document.getElementById('distPaketId').value = '';
        document.getElementById('distJumlah').value = '1';
        document.getElementById('distStatus').value = 'selesai';
        document.getElementById('distHandoverDate').value = "{{ now()->format('Y-m-d') }}";
        document.getElementById('distCatatan').value = '';
        clearModalSignature();
        triggerDistStockPreview();
        document.getElementById('distribusiModalBackdrop').classList.remove('hidden');
    }

    function openEditDistribusiFromBtn(btn) {
        document.getElementById('distModalTitle').textContent = 'Edit Catatan Distribusi PMT #' + btn.dataset.id;
        document.getElementById('distribusiModalForm').action = "/pmt/distribusi/" + btn.dataset.id;
        document.getElementById('distModalMethod').value = 'PUT';
        document.getElementById('distQrInput').value = '';
        document.getElementById('distQrFeedback').classList.add('hidden');
        document.getElementById('distBalitaId').value = btn.dataset.balitaId;
        document.getElementById('distPaketId').value = btn.dataset.paketId;
        document.getElementById('distJumlah').value = btn.dataset.jumlah;
        document.getElementById('distStatus').value = btn.dataset.status;
        document.getElementById('distHandoverDate').value = btn.dataset.handoverDate;
        document.getElementById('distCatatan').value = btn.dataset.catatan || '';
        clearModalSignature();
        triggerDistStockPreview();
        document.getElementById('distribusiModalBackdrop').classList.remove('hidden');
    }

    function closeDistribusiModal() {
        stopDistribusiCamera();
        document.getElementById('distribusiModalBackdrop').classList.add('hidden');
    }

    function toggleDistribusiCamera() {
        if (distCameraActive) {
            stopDistribusiCamera();
        } else {
            startDistribusiCamera();
        }
    }

    function startDistribusiCamera() {
        const wrapper = document.getElementById('distQrReaderWrapper');
        const btn = document.getElementById('btnToggleDistQr');
        if (typeof Html5Qrcode === 'undefined') {
            showQrFeedback(false, 'Library pemindai QR belum termuat. Silakan ketik kode QR secara manual.');
            return;
        }
        wrapper.classList.remove('hidden');
        if (!distQrScanner) {
            distQrScanner = new Html5Qrcode('dist-qr-reader');
        }
        distQrScanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 220, height: 220 } },
            (decodedText) => {
                document.getElementById('distQrInput').value = decodedText;
                stopDistribusiCamera();
                lookupBalitaByQrCode();
            },
            () => {}
        ).then(() => {
            distCameraActive = true;
            btn.querySelector('span').textContent = 'Matikan Kamera QR';
        }).catch(() => {
            wrapper.classList.add('hidden');
            showQrFeedback(false, 'Kamera tidak dapat diakses. Gunakan kolom input kode QR di bawah ini.');
        });
    }

    function stopDistribusiCamera() {
        const wrapper = document.getElementById('distQrReaderWrapper');
        const btn = document.getElementById('btnToggleDistQr');
        if (distQrScanner && distCameraActive) {
            distQrScanner.stop().catch(() => {}).finally(() => {
                distCameraActive = false;
                wrapper.classList.add('hidden');
                if (btn) btn.querySelector('span').textContent = 'Aktifkan Kamera QR';
            });
        } else {
            wrapper.classList.add('hidden');
        }
    }

    function showQrFeedback(ok, html) {
        const fb = document.getElementById('distQrFeedback');
        fb.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-800', 'border', 'border-emerald-200', 'bg-rose-50', 'text-rose-800', 'border-rose-200');
        if (ok) {
            fb.classList.add('bg-emerald-50', 'text-emerald-800', 'border', 'border-emerald-200');
        } else {
            fb.classList.add('bg-rose-50', 'text-rose-800', 'border', 'border-rose-200');
        }
        fb.innerHTML = html;
    }

    async function lookupBalitaByQrCode() {
        const code = document.getElementById('distQrInput').value.trim();
        if (!code) {
            showQrFeedback(false, 'Masukkan atau pindai kode QR balita terlebih dahulu.');
            return;
        }

        try {
            const url = new URL("{{ route('pmt.distribusi.scan-balita') }}", window.location.origin);
            url.searchParams.set('code', code);

            const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
            const data = await res.json();

            if (!res.ok || !data.found) {
                showQrFeedback(false, data.message || 'QR Code balita tidak ditemukan.');
                return;
            }

            const b = data.balita;
            document.getElementById('distBalitaId').value = b.id;

            if (data.recommended_pakets && data.recommended_pakets.length > 0 && !document.getElementById('distPaketId').value) {
                document.getElementById('distPaketId').value = data.recommended_pakets[0].id;
            }

            showQrFeedback(true, `<strong>Balita Ditemukan:</strong> ${b.name} (${b.age_months} bulan) &middot; Wali: ${b.orang_tua_nama} &middot; QR: <span class="font-mono">${b.qr_code}</span>`);
            triggerDistStockPreview();
        } catch (e) {
            showQrFeedback(false, 'Gagal memverifikasi QR Code balita.');
        }
    }

    async function triggerDistStockPreview() {
        const paketId = document.getElementById('distPaketId').value;
        const jumlah = parseFloat(document.getElementById('distJumlah').value) || 0;
        const balitaId = document.getElementById('distBalitaId').value;
        const badge = document.getElementById('distStockBadge');
        const list = document.getElementById('distStockPlanList');
        const ageBox = document.getElementById('distAgeWarningBox');

        ageBox.classList.add('hidden');

        if (!paketId || jumlah <= 0) {
            badge.textContent = 'Menunggu pilihan';
            badge.className = 'text-[11px] font-bold px-2 py-0.5 rounded bg-slate-200 text-slate-700';
            list.innerHTML = 'Pilih paket PMT dan jumlah untuk memvalidasi ketersediaan stok gudang secara otomatis.';
            return;
        }

        try {
            const res = await fetch("{{ route('pmt.distribusi.preview-stock') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ paket_id: paketId, jumlah: jumlah, balita_id: balitaId || null })
            });
            const data = await res.json();

            if (data.age_check && !data.age_check.compatible && data.age_check.warning) {
                ageBox.textContent = 'Peringatan Usia Sasaran (KF-26): ' + data.age_check.warning;
                ageBox.classList.remove('hidden');
            }

            if (data.sufficient) {
                badge.textContent = 'Stok Mencukupi (FEFO Siap)';
                badge.className = 'text-[11px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800';
            } else {
                badge.textContent = 'Stok Tidak Mencukupi';
                badge.className = 'text-[11px] font-bold px-2 py-0.5 rounded bg-rose-100 text-rose-700';
            }

            let html = '<div class="space-y-1.5">';
            (data.plan || []).forEach(item => {
                const statusCls = item.sufficient ? 'border-slate-200 bg-white' : 'border-rose-200 bg-rose-50/70';
                const batchesTxt = item.sufficient
                    ? (item.allocations || []).map(a => `${a.no_batch} (-${a.allocated_qty})`).join(', ')
                    : `Kurang ${(item.needed_qty - item.available_qty).toFixed(2)} ${item.unit_type}`;
                html += `
                    <div class="flex items-center justify-between p-2 rounded-lg border ${statusCls} text-[11px]">
                        <div>
                            <span class="font-bold text-slate-800">${item.barang_nama}</span>
                            <span class="text-slate-400 block">Butuh: ${item.needed_qty} ${item.unit_type} &middot; Tersedia: ${item.available_qty} ${item.unit_type}</span>
                        </div>
                        <span class="font-mono font-semibold ${item.sufficient ? 'text-teal-700' : 'text-rose-700'}">${batchesTxt}</span>
                    </div>
                `;
            });
            html += '</div>';
            list.innerHTML = html;
        } catch (e) {
            list.innerHTML = '<span class="text-rose-600">Gagal mengecek ketersediaan stok gudang.</span>';
        }
    }
</script>
@endpush
@endsection
