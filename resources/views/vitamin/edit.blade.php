@extends('layouts.app')

@section('title', 'Ubah Pencatatan Vitamin')

@section('content')
    <div class="mb-6 flex items-center gap-2 text-xs font-medium text-slate-400">
        <a href="{{ route('kms.index') }}" class="hover:text-slate-600">KMS Digital</a>
        <span>/</span>
        <a href="{{ route('vitamin.index') }}" class="hover:text-slate-600">Vitamin &amp; Suplemen</a>
        <span>/</span>
        <span class="font-semibold text-slate-700">Ubah Pencatatan</span>
    </div>
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Ubah Pencatatan Vitamin &amp; Suplemen</h1>
        <p class="mt-1 text-sm text-slate-500">Petugas pencatat asli tidak diubah saat memperbarui catatan.</p>
    </div>
    <section class="max-w-3xl rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="mb-5 text-sm font-bold text-slate-800">Informasi Pemberian</h2>
        @include('vitamin._form')
        @include('vitamin._duplicate-card')
    </section>
@endsection
