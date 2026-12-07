@extends('layouts.app')

@section('title', 'Jadwal Imunisasi')

@section('content')
    <nav class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('kms.index') }}" class="hover:text-slate-700">KMS Digital</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('imunisasi.index') }}" class="hover:text-slate-700">Imunisasi</a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-slate-800">Jadwal</span>
    </nav>

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Jadwal Imunisasi</h1>
            <p class="mt-1 text-sm text-slate-500">Pemantauan jadwal imunisasi rutin untuk {{ $balita->name }}.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('balita.kartu-imunisasi', $balita) }}"
               id="kartu-imunisasi-pdf"
               target="_blank"
               rel="noopener"
               class="inline-flex min-h-11 items-center justify-center rounded-lg bg-teal-700 px-4 text-sm font-semibold text-white hover:bg-teal-800">
                Cetak Kartu PDF
            </a>
            <a href="{{ route('balita.kartu-imunisasi', ['balita' => $balita, 'unduh' => 1]) }}"
               class="inline-flex min-h-11 items-center justify-center rounded-lg border border-teal-700 bg-white px-4 text-sm font-semibold text-teal-800 hover:bg-teal-50">
                Unduh kartu
            </a>
            <a href="{{ route('imunisasi.index', ['balita_id' => $balita->id]) }}"
               class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Riwayat imunisasi
            </a>
        </div>
    </div>
    @if($riwayatKosong)
        <p class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            Riwayat masih kosong. Kartu akan memuat jadwal dengan keterangan "data belum lengkap".
        </p>
    @endif

    <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6" aria-label="Identitas balita">
        <div class="flex items-start gap-4">
            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-teal-100 text-lg font-bold text-teal-800" aria-hidden="true">
                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($balita->name, 0, 1)) }}
            </div>
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-bold text-slate-900">{{ $balita->name }}</h2>
                <dl class="mt-3 grid grid-cols-1 gap-x-6 gap-y-2 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div><dt class="inline text-slate-500">Usia:</dt> <dd class="inline font-medium text-slate-800">{{ $jadwal['usia_bulan'] }} bulan</dd></div>
                    <div><dt class="inline text-slate-500">Jenis kelamin:</dt> <dd class="inline font-medium text-slate-800">{{ $balita->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd></div>
                    <div><dt class="inline text-slate-500">Tanggal lahir:</dt> <dd class="inline font-medium text-slate-800">{{ $balita->birth_date->locale('id')->isoFormat('D MMM YYYY') }}</dd></div>
                    <div><dt class="inline text-slate-500">Nama orang tua:</dt> <dd class="inline font-medium text-slate-800">{{ $balita->orangTua?->name ?? '-' }}</dd></div>
                    @can('view-balita-identity')
                        <div><dt class="inline text-slate-500">NIK orang tua:</dt> <dd class="inline font-medium text-slate-800">{{ $balita->orangTua?->nik ?? '-' }}</dd></div>
                    @endcan
                </dl>
            </div>
        </div>
    </section>

    <section class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan jadwal">
        @foreach([
            ['label' => 'Sudah diberikan', 'value' => $jadwal['ringkasan']['selesai'], 'tone' => 'text-emerald-700'],
            ['label' => 'Waktunya diberikan', 'value' => $jadwal['ringkasan']['waktunya'], 'tone' => 'text-amber-700'],
            ['label' => 'Terlambat', 'value' => $jadwal['ringkasan']['terlambat'], 'tone' => 'text-rose-700'],
            ['label' => 'Belum waktunya', 'value' => $jadwal['ringkasan']['belum_waktunya'], 'tone' => 'text-slate-600'],
        ] as $stat)
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-sm text-slate-500">{{ $stat['label'] }}</p>
                <p class="mt-1 text-2xl font-extrabold {{ $stat['tone'] }}">{{ $stat['value'] }}</p>
            </div>
        @endforeach
    </section>

    @if($jadwal['ringkasan']['terlambat'] > 0)
        <aside class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-rose-950" role="status">
            <p class="font-semibold">
                Ada {{ $jadwal['ringkasan']['terlambat'] }} dosis imunisasi yang melewati jadwal dan belum tercatat:
                {{ implode(', ', $jadwal['ringkasan']['daftar_terlambat']) }}.
            </p>
            <p class="mt-1 text-sm">Jika dosis sudah diberikan, catat riwayatnya (mis. dari Buku KIA).</p>
        </aside>
    @endif

    <section class="mb-6 rounded-2xl border border-teal-200 bg-teal-50 p-4 sm:p-5" aria-labelledby="next-vaccine-title">
        <h2 id="next-vaccine-title" class="font-bold text-teal-950">Imunisasi berikutnya</h2>
        @if($jadwal['berikutnya'])
            <p class="mt-1 text-sm font-semibold text-teal-900">{{ $jadwal['berikutnya']['label'] }}</p>
            <p class="mt-1 text-sm text-teal-800">
                Jadwal: {{ \Carbon\Carbon::parse($jadwal['berikutnya']['tanggal_mulai'])->locale('id')->isoFormat('D MMM YYYY') }}
                – {{ \Carbon\Carbon::parse($jadwal['berikutnya']['tanggal_tenggat'])->locale('id')->isoFormat('D MMM YYYY') }}
            </p>
        @else
            <p class="mt-1 text-sm text-teal-800">Semua item dalam jadwal ini sudah tercatat selesai.</p>
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-4 sm:p-5">
            <h2 class="font-bold text-slate-900">Rincian jadwal</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">Vaksin</th>
                        <th scope="col" class="px-4 py-3">Jadwal</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($kelompokJadwal as $usia => $items)
                        <tr class="bg-slate-100">
                            <th colspan="4" class="px-4 py-2 text-left font-bold text-slate-700">{{ $usia }}</th>
                        </tr>
                        @foreach($items as $item)
                            @php
                                $tanggalMulai = \Carbon\Carbon::parse($item['tanggal_mulai'])->locale('id')->isoFormat('D MMM YYYY');
                                $tanggalTenggat = \Carbon\Carbon::parse($item['tanggal_tenggat'])->locale('id')->isoFormat('D MMM YYYY');
                            @endphp
                            <tr data-kode-dosis="{{ $item['kode'] }}" class="{{ $item['status'] === 'terlambat' ? 'bg-rose-50/60' : '' }}">
                                <td class="px-4 py-4 align-top">
                                    <div class="font-semibold text-slate-900">{{ $item['label'] }}</div>
                                    <div class="mt-1 text-xs text-slate-500">Dosis ke-{{ $item['dosis_ke'] }}</div>
                                    @if($item['catatan'])
                                        <p class="mt-2 text-xs text-amber-800">{{ $item['catatan'] }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 align-top text-slate-700">
                                    <div>{{ $tanggalMulai }}</div>
                                    <div class="mt-1 text-xs text-slate-500">Tenggat: {{ $tanggalTenggat }}</div>
                                </td>
                                <td class="px-4 py-4 align-top">
                                    @if($item['status'] === 'sudah')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                            <span aria-hidden="true">✓</span> Sudah diberikan
                                        </span>
                                        <p class="mt-1 text-xs text-slate-600">
                                            {{ \Carbon\Carbon::parse($item['diberikan']['tanggal'])->locale('id')->isoFormat('D MMM YYYY') }}
                                            · {{ $item['diberikan']['petugas'] ?? 'Petugas tidak diketahui' }}
                                        </p>
                                    @elseif($item['status'] === 'waktunya')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-900">
                                            <span aria-hidden="true">◷</span> Waktunya diberikan
                                        </span>
                                    @elseif($item['status'] === 'terlambat')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-800">
                                            <span aria-hidden="true">!</span> Terlambat
                                        </span>
                                        <p class="mt-1 text-xs font-semibold text-rose-800">{{ $item['label_terlambat'] }}</p>
                                    @elseif($item['status'] === 'belum_waktunya')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                            <span aria-hidden="true">○</span> Belum waktunya
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-right align-top">
                                    @if($item['diberikan'])
                                        <a href="{{ route('imunisasi.show', $item['diberikan']['id']) }}"
                                           class="inline-flex min-h-11 items-center justify-center rounded-lg px-3 text-sm font-semibold text-teal-700 hover:bg-teal-50">
                                            Lihat
                                        </a>
                                    @else
                                        @can('access-module', ['imunisasi', 'create'])
                                            <a href="{{ route('imunisasi.create', ['balita_id' => $balita->id, 'jenis_vaksin' => $item['kode']]) }}"
                                               class="inline-flex min-h-11 items-center justify-center rounded-lg bg-teal-700 px-3 text-sm font-semibold text-white hover:bg-teal-800">
                                                Catat
                                            </a>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if(count($jadwal['peringatan']) || count($jadwal['di_luar_jadwal']))
        <section class="mt-6 space-y-3" aria-label="Informasi catatan">
            @foreach($jadwal['peringatan'] as $peringatan)
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    {{ $peringatan['pesan'] }}
                </div>
            @endforeach
            @if(count($jadwal['di_luar_jadwal']))
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <h2 class="font-bold text-slate-800">Catatan di luar jadwal</h2>
                    <ul class="mt-2 space-y-1 text-sm text-slate-700">
                        @foreach($jadwal['di_luar_jadwal'] as $catatan)
                            <li>
                                {{ $catatan['jenis_vaksin'] }} ·
                                {{ \Carbon\Carbon::parse($catatan['tanggal'])->locale('id')->isoFormat('D MMM YYYY') }}
                                · {{ $catatan['petugas'] ?? 'Petugas tidak diketahui' }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>
    @endif

    <p class="mt-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm leading-6 text-blue-950">
        Penanda 'terlambat' muncul bila tanggal target sudah lewat dan dosis belum tercatat. Keputusan pemberian imunisasi ditetapkan oleh tenaga kesehatan.
    </p>
@endsection
