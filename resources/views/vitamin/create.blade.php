@extends('layouts.app')

@section('title', 'Tambah Pencatatan Vitamin')

@section('content')
    <div class="mb-6 flex items-center gap-2 text-xs font-medium text-slate-400">
        <a href="{{ route('kms.index') }}" class="hover:text-slate-600">KMS Digital</a>
        <span>/</span>
        <a href="{{ route('vitamin.index') }}" class="hover:text-slate-600">Vitamin &amp; Suplemen</a>
        <span>/</span>
        <span class="font-semibold text-slate-700">Tambah Pencatatan</span>
    </div>
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Tambah Pencatatan Vitamin &amp; Suplemen</h1>
        <p class="mt-1 text-sm text-slate-500">Isi data pemberian sesuai arahan tenaga kesehatan.</p>
    </div>
    <section class="max-w-3xl rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="mb-5 text-sm font-bold text-slate-800">Informasi Pemberian</h2>
        @include('vitamin._form')
        @include('vitamin._duplicate-card')
    </section>
@endsection
