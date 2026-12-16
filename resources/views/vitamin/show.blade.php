@extends('layouts.app')

@section('title', 'Detail Pencatatan Vitamin')

@section('content')
    <div class="mb-6 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
        <a href="{{ route('kms.index') }}" class="hover:text-slate-600">KMS Digital</a>
        <span>/</span>
        <a href="{{ route('vitamin.index') }}" class="hover:text-slate-600">Vitamin &amp; Suplemen</a>
        <span>/</span>
        <span class="font-semibold text-slate-700">Detail Catatan</span>
    </div>

    <div class="mb-6">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Detail Pemberian Vitamin &amp; Suplemen</h1>
        <p class="mt-1 text-sm text-slate-500">Informasi catatan pemberian dan riwayat vitamin balita.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white lg:col-span-2">
            <div class="border-b border-slate-200 bg-slate-50 p-4"><h2 class="text-sm font-bold text-slate-800">Informasi Pemberian</h2></div>
            <dl class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
                <div><dt class="text-xs font-semibold text-slate-500">Jenis</dt><dd class="mt-1 text-lg font-bold text-slate-900">{{ $vitamin->jenis_vit }}</dd></div>
                <div><dt class="text-xs font-semibold text-slate-500">Dosis</dt><dd class="mt-1 text-sm text-slate-800">{{ $vitamin->dosis }}</dd></div>
                <div><dt class="text-xs font-semibold text-slate-500">Tanggal Pemberian</dt><dd class="mt-1 text-sm text-slate-800">{{ $vitamin->date->locale('id')->isoFormat('D MMM YYYY') }}</dd></div>
                <div><dt class="text-xs font-semibold text-slate-500">Periode</dt><dd class="mt-1 text-sm text-slate-800">{{ \App\Models\PemberianVitamin::labelPeriode($vitamin->date) }}</dd></div>
                <div><dt class="text-xs font-semibold text-slate-500">Petugas Pencatat</dt><dd class="mt-1 text-sm text-slate-800">{{ $vitamin->petugas?->name ?? '-' }}</dd></div>
            </dl>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 bg-slate-50 p-4"><h2 class="text-sm font-bold text-slate-800">Data Balita</h2></div>
            <dl class="space-y-4 p-5">
                <div><dt class="text-xs font-semibold text-slate-500">Nama Balita</dt><dd class="mt-1 text-sm font-bold text-slate-900">{{ $vitamin->balita->name }}</dd></div>
                <div><dt class="text-xs font-semibold text-slate-500">Orang Tua</dt><dd class="mt-1 text-sm text-slate-800">{{ $vitamin->balita->orangTua?->name ?? '-' }}</dd></div>
                <div><dt class="text-xs font-semibold text-slate-500">Usia</dt><dd class="mt-1 text-sm text-slate-800">{{ $usiaBulan }} bulan</dd></div>
                <div><dt class="text-xs font-semibold text-slate-500">Jenis Kelamin</dt><dd class="mt-1 text-sm text-slate-800">{{ $vitamin->balita->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd></div>
                @can('view-balita-identity')
                    <div><dt class="text-xs font-semibold text-slate-500">NIK Orang Tua</dt><dd class="mt-1 text-sm text-slate-800">{{ $vitamin->balita->orangTua?->nik ?? '-' }}</dd></div>
                @endcan
            </dl>
        </section>
    </div>

    <div class="mt-6 flex flex-wrap gap-2">
        @can('access-vitamin', 'edit')
            <a href="{{ route('vitamin.edit', $vitamin) }}" class="inline-flex min-h-11 items-center rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white hover:bg-blue-800">Ubah</a>
        @endcan
        @can('access-vitamin', 'delete')
            <button type="button" onclick="document.getElementById('hapus-vitamin').showModal()" class="inline-flex min-h-11 items-center rounded-lg bg-rose-700 px-4 text-sm font-semibold text-white hover:bg-rose-800">Hapus</button>
        @endcan
        @can('access-vitamin', 'create')
            <a href="{{ route('vitamin.create', ['balita_id' => $vitamin->balita_id]) }}" class="inline-flex min-h-11 items-center rounded-lg border border-teal-700 px-4 text-sm font-semibold text-teal-800 hover:bg-teal-50">Tambah Catatan Balita Ini</a>
        @endcan
        <a href="{{ route('vitamin.index', ['balita_id' => $vitamin->balita_id]) }}" class="inline-flex min-h-11 items-center rounded-lg bg-slate-100 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-200">Kembali ke Daftar</a>
    </div>

    @can('access-vitamin', 'delete')
        <dialog id="hapus-vitamin" class="w-[calc(100%-2rem)] max-w-md rounded-xl p-0 shadow-xl backdrop:bg-slate-900/50">
            <div class="p-6">
                <h2 class="text-lg font-bold text-slate-900">Hapus catatan vitamin?</h2>
                <p class="mt-2 text-sm text-slate-600">Catatan ini akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.</p>
                <form action="{{ route('vitamin.destroy', $vitamin) }}" method="POST" class="mt-5 flex justify-end gap-2">
                    @csrf
                    @method('DELETE')
                    <button type="button" onclick="document.getElementById('hapus-vitamin').close()" class="inline-flex min-h-11 items-center rounded-lg bg-slate-100 px-4 text-sm font-semibold text-slate-700">Batal</button>
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-rose-700 px-4 text-sm font-semibold text-white">Ya, Hapus</button>
                </form>
            </div>
        </dialog>
    @endcan

    <section class="mt-8 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 p-4"><h2 class="text-sm font-bold text-slate-800">Riwayat Vitamin &amp; Suplemen {{ $vitamin->balita->name }}</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[650px] divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Dosis</th><th class="px-4 py-3">Periode</th><th class="px-4 py-3">Petugas</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($riwayat as $item)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">{{ $item->date->locale('id')->isoFormat('D MMM YYYY') }}</td>
                            <td class="px-4 py-3">{{ $item->jenis_vit }}</td>
                            <td class="px-4 py-3">{{ $item->dosis }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ \App\Models\PemberianVitamin::labelPeriode($item->date) }}</td>
                            <td class="px-4 py-3">{{ $item->petugas?->name ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
