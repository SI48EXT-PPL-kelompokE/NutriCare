@extends('layouts.app')

@section('title', 'Perbarui Surat Rujukan - ' . $rujukan->nomor_surat)

@section('content')
<div class="mx-auto w-full min-w-0 max-w-4xl space-y-5">
    <nav aria-label="Navigasi surat rujukan" class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs font-medium text-slate-600">
        <a href="{{ route('jadwal.index') }}" class="hover:text-teal-700 hover:underline">Jadwal & Rujukan</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('rujukan.index') }}" class="hover:text-teal-700 hover:underline">Surat Rujukan</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page" class="font-semibold text-slate-900">Edit Surat</span>
    </nav>

    <header class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:p-6 md:flex-row md:items-start md:justify-between">
        <div class="min-w-0">
            <span class="inline-block max-w-full rounded-md bg-teal-50 px-2.5 py-1 font-mono text-xs font-semibold break-all text-teal-800">{{ $rujukan->nomor_surat }}</span>
            <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Perbarui Surat Rujukan</h1>
            <p class="mt-1 text-sm text-slate-600">Ubah fasilitas tujuan, alasan rujukan, atau status tindak lanjut.</p>
        </div>
        <a href="{{ route('rujukan.show', $rujukan) }}" class="inline-flex min-h-10 shrink-0 items-center self-start rounded-lg border border-slate-300 px-3 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
            Kembali ke Detail
        </a>
    </header>

    <section aria-labelledby="ringkasan-surat" class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
        <h2 id="ringkasan-surat" class="text-sm font-semibold text-slate-900">Ringkasan surat</h2>
        <dl class="mt-4 grid gap-2 sm:gap-3 md:grid-cols-3">
            <div class="min-w-0 rounded-xl bg-slate-50 p-3">
                <dt class="text-xs font-medium text-slate-600">Balita</dt>
                <dd class="mt-1 text-sm font-semibold wrap-anywhere text-slate-900">{{ $rujukan->balita?->name ?? '-' }}</dd>
                <dd class="mt-1 text-xs text-slate-600">JK: {{ $rujukan->balita?->jenis_kelamin ?? '-' }} · Lahir: {{ $rujukan->balita?->birth_date?->format('d M Y') ?? '-' }}</dd>
            </div>
            <div class="min-w-0 rounded-xl bg-slate-50 p-3">
                <dt class="text-xs font-medium text-slate-600">Orang tua / wali</dt>
                <dd class="mt-1 text-sm font-semibold wrap-anywhere text-slate-900">{{ $rujukan->balita?->orangTua?->name ?? '-' }}</dd>
                <dd class="mt-1 text-xs wrap-anywhere text-slate-600">NIK: {{ $rujukan->balita?->orangTua?->nik ?? '-' }}</dd>
            </div>
            <div class="min-w-0 rounded-xl bg-slate-50 p-3">
                <dt class="text-xs font-medium text-slate-600">Tenaga kesehatan penerbit</dt>
                <dd class="mt-1 text-sm font-semibold wrap-anywhere text-slate-900">{{ $rujukan->nakes?->name ?? '-' }}</dd>
                <dd class="mt-1 text-xs text-slate-600">{{ $rujukan->created_at->format('d M Y, H:i') }} WIB</dd>
            </div>
        </dl>
    </section>

    <form method="POST" action="{{ route('rujukan.update', $rujukan) }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:p-6">
        @csrf
        @method('PUT')

        <div>
            <label for="faskes_tujuan" class="mb-2 block text-sm font-semibold text-slate-800">
                Fasilitas Kesehatan Tujuan Rujukan <span class="text-rose-700">*</span>
            </label>
            <input type="text" name="faskes_tujuan" id="faskes_tujuan" value="{{ old('faskes_tujuan', $rujukan->faskes_tujuan) }}" required
                @error('faskes_tujuan') aria-invalid="true" aria-describedby="faskes-tujuan-error" @enderror
                class="w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-100 focus:outline-none @error('faskes_tujuan') border-rose-500 @else border-slate-300 @enderror">
            @error('faskes_tujuan')
                <p id="faskes-tujuan-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="alasan" class="mb-2 block text-sm font-semibold text-slate-800">
                Alasan Rujukan / Diagnosis Medis <span class="text-rose-700">*</span>
            </label>
            <textarea name="alasan" id="alasan" rows="4" required
                @error('alasan') aria-invalid="true" aria-describedby="alasan-error" @enderror
                class="block w-full resize-y rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-100 focus:outline-none @error('alasan') border-rose-500 @else border-slate-300 @enderror">{{ old('alasan', $rujukan->alasan) }}</textarea>
            @error('alasan')
                <p id="alasan-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="status_follow_up" class="mb-2 block text-sm font-semibold text-slate-800">
                Status Tindak Lanjut <span class="text-rose-700">*</span>
            </label>
            <select name="status_follow_up" id="status_follow_up" required
                @error('status_follow_up') aria-invalid="true" aria-describedby="status-follow-up-error" @enderror
                class="w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-100 focus:outline-none @error('status_follow_up') border-rose-500 @else border-slate-300 @enderror">
                <option value="belum" {{ old('status_follow_up', $rujukan->status_follow_up) === 'belum' ? 'selected' : '' }}>Belum diproses</option>
                <option value="proses" {{ old('status_follow_up', $rujukan->status_follow_up) === 'proses' ? 'selected' : '' }}>Dalam proses</option>
                <option value="selesai" {{ old('status_follow_up', $rujukan->status_follow_up) === 'selesai' ? 'selected' : '' }}>Selesai</option>
            </select>
            @error('status_follow_up')
                <p id="status-follow-up-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
            <a href="{{ route('rujukan.show', $rujukan) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-4 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                Batal
            </a>
            <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#00685F] px-5 text-sm font-semibold text-white transition-colors hover:bg-teal-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                <svg aria-hidden="true" class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
