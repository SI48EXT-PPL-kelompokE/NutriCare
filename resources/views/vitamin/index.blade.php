@extends('layouts.app')

@section('title', 'Pemberian Vitamin & Suplemen')

@section('content')
    <div class="mb-6 flex items-center gap-2 text-xs font-medium text-slate-400">
        <a href="{{ route('kms.index') }}" class="hover:text-slate-600">KMS Digital</a>
        <span>/</span>
        <span class="font-semibold text-slate-700">Vitamin &amp; Suplemen</span>
    </div>

    <div class="mb-6">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Pemberian Vitamin &amp; Suplemen</h1>
        <p class="mt-1 text-xs text-slate-500">Catat riwayat vitamin dan suplemen yang diberikan kepada balita.</p>
    </div>

    @include('vitamin._tabs')

    <div class="mb-6 rounded-xl border border-slate-200 bg-white p-4">
        <x-search-form results="search-results" :action="route('vitamin.index')" class="flex flex-col gap-3 lg:flex-row">
            <x-search-input :value="request('search')" placeholder="Cari balita, orang tua, jenis, atau dosis..." wrapper-class="min-w-0 flex-1" />
            @if(request()->filled('balita_id'))
                <input type="hidden" name="balita_id" value="{{ request('balita_id') }}">
            @endif
            <div class="w-full lg:w-48">
                <label for="jenis_vit_filter" class="sr-only">Jenis vitamin</label>
                <select id="jenis_vit_filter" name="jenis_vit" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="">Semua jenis</option>
                    @foreach($jenisVitamin as $jenis)
                        <option value="{{ $jenis }}" @selected(request('jenis_vit') === $jenis)>{{ $jenis }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full lg:w-40">
                <label for="tanggal_dari" class="sr-only">Dari tanggal</label>
                <input id="tanggal_dari" type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>
            <div class="w-full lg:w-40">
                <label for="tanggal_sampai" class="sr-only">Sampai tanggal</label>
                <input id="tanggal_sampai" type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="min-h-11 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-slate-100 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-200">Filter</button>
                @can('access-vitamin', 'create')
                    <a href="{{ route('vitamin.create', request()->only('balita_id')) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-teal-700 px-4 text-sm font-semibold text-white hover:bg-teal-800">Tambah Pencatatan</a>
                @endcan
            </div>
        </x-search-form>
    </div>

    <x-table-card id="search-results" aria-live="polite">
        <div class="border-b border-slate-200 p-4">
            <h2 class="text-sm font-bold text-slate-800">Daftar Catatan Vitamin &amp; Suplemen</h2>
        </div>
        @if($pemberianVitamin->isNotEmpty())
            <x-data-table>
                <x-slot:head>
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left">Tanggal</th>
                        <th scope="col" class="px-4 py-3 text-left">Balita</th>
                        <th scope="col" class="px-4 py-3 text-left">Jenis</th>
                        <th scope="col" class="px-4 py-3 text-left">Dosis</th>
                        <th scope="col" class="px-4 py-3 text-left">Periode</th>
                        <th scope="col" class="px-4 py-3 text-left">Petugas</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:head>
                @foreach($pemberianVitamin as $item)
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-700">{{ $item->date->locale('id')->isoFormat('D MMM YYYY') }}</td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-sm text-slate-800">{{ $item->balita->name }}</div>
                            <div class="text-xs text-slate-500">{{ $item->balita->orangTua?->name ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3"><span class="inline-flex min-h-7 items-center rounded-full bg-teal-50 px-3 text-xs font-semibold text-teal-800">{{ $item->jenis_vit }}</span></td>
                        <td class="px-4 py-3 text-sm text-slate-700">{{ $item->dosis }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-sm text-slate-700">{{ \App\Models\PemberianVitamin::labelPeriode($item->date) }}</td>
                        <td class="px-4 py-3 text-sm text-slate-700">{{ $item->petugas?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex flex-wrap items-center justify-end gap-1">
                                <a href="{{ route('vitamin.show', $item) }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-xs font-semibold text-teal-700 hover:bg-teal-50">Lihat</a>
                                @can('access-vitamin', 'edit')
                                    <a href="{{ route('vitamin.edit', $item) }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-xs font-semibold text-blue-700 hover:bg-blue-50">Ubah</a>
                                @endcan
                                @can('access-vitamin', 'delete')
                                    <form action="{{ route('vitamin.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus catatan vitamin ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg px-3 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>
        @else
            <x-empty-state title="Belum ada catatan vitamin dan suplemen." description="Tambahkan catatan pemberian vitamin atau suplemen balita.">
                @can('access-vitamin', 'create')
                    <a href="{{ route('vitamin.create', request()->only('balita_id')) }}" class="inline-flex min-h-11 items-center rounded-lg bg-teal-700 px-4 text-sm font-semibold text-white hover:bg-teal-800">Tambah Pencatatan</a>
                @endcan
            </x-empty-state>
        @endif
        <x-pagination :paginator="$pemberianVitamin" label="catatan vitamin dan suplemen" />
    </x-table-card>
@endsection
