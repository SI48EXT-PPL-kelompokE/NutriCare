@extends('layouts.app')

@section('title', 'Detail Distribusi PMT & BAST')

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">

    <!-- Top Back & Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <a href="{{ route('pmt.distribusi.index') }}" class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-slate-500 hover:text-teal-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Riwayat Distribusi PMT</span>
        </a>

        <div class="flex flex-wrap items-center gap-2">
            <a id="btn-bast-pdf"
               href="{{ route('pmt.distribusi.bast-pdf', $distribusi) }}"
               target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2 bg-[#0f766e] hover:bg-[#0d6e60] text-white text-xs font-bold rounded-xl shadow-xs transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak BAST PDF</span>
            </a>

            <a href="{{ route('pmt.distribusi.bast-pdf', ['distribusi' => $distribusi, 'download' => 1]) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-all">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Unduh PDF</span>
            </a>

            @can('access-module', ['distribusi_pmt', 'delete'])
            <form method="POST" action="{{ route('pmt.distribusi.destroy', $distribusi) }}"
                  onsubmit="return confirm('Hapus catatan distribusi ini? Stok yang terpotong akan dikembalikan otomatis ke gudang.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-bold rounded-xl border border-rose-200 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Hapus</span>
                </button>
            </form>
            @endcan
        </div>
    </div>

    <!-- Header Summary Card -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-6 space-y-5 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-lg bg-teal-50 text-teal-800 border border-teal-200">
                        {{ $bastNumber }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold {{ $distribusi->status === 'selesai' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($distribusi->status === 'dijadwalkan' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-rose-50 text-rose-700 border border-rose-200') }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $distribusi->status === 'selesai' ? 'bg-emerald-500' : ($distribusi->status === 'dijadwalkan' ? 'bg-amber-500' : 'bg-rose-500') }}"></span>
                        {{ ucfirst($distribusi->status) }}
                    </span>
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                    Berita Acara Serah Terima PMT &mdash; {{ $distribusi->balita?->name }}
                </h2>
                <p class="text-xs text-slate-500 mt-1">
                    Tanggal Serah Terima: <strong>{{ $distribusi->handover_date?->translatedFormat('d F Y') ?? '-' }}</strong>
                    &bull; Petugas: <strong>{{ $distribusi->petugas?->name ?? '-' }}</strong>
                </p>
            </div>

            <div class="bg-teal-50/70 border border-teal-100 rounded-xl px-5 py-3 text-center shrink-0">
                <span class="text-[11px] font-semibold text-teal-700 uppercase block">Jumlah Disalurkan</span>
                <span class="text-2xl font-black text-teal-900">
                    {{ number_format((float) $distribusi->jumlah, 0, ',', '.') }}
                </span>
                <span class="text-xs font-semibold text-teal-700 block">{{ $distribusi->paket?->unit_type ?? 'paket' }}</span>
            </div>
        </div>

        @if (! $ageCheck['compatible'] && $ageCheck['warning'])
            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-medium flex items-start gap-2.5">
                <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span><strong>Peringatan Usia Sasaran (KF-26):</strong> {{ $ageCheck['warning'] }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 space-y-1.5 text-xs">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Identitas Balita &amp; Orang Tua</span>
                <div class="font-bold text-sm text-slate-900">{{ $distribusi->balita?->name ?? '-' }}</div>
                <div class="text-slate-600">Kode QR: <span class="font-mono font-semibold text-indigo-700">{{ $distribusi->balita?->qr_code ?? '-' }}</span></div>
                <div class="text-slate-600">Usia Saat Ini: <strong>{{ $ageCheck['age_months'] }} bulan</strong></div>
                <div class="text-slate-600">Orang Tua / Wali: <strong>{{ $distribusi->balita?->orangTua?->name ?? '-' }}</strong> (NIK: {{ $distribusi->balita?->orangTua?->nik ?? '-' }})</div>
                <div class="text-slate-500">{{ $distribusi->balita?->orangTua?->alamat ?? '-' }}</div>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 space-y-1.5 text-xs">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Detail Paket PMT</span>
                <div class="font-bold text-sm text-slate-900">{{ $distribusi->paket?->nama_paket_pmt ?? '-' }}</div>
                <div class="text-slate-600">Sasaran Usia: <strong>{{ $distribusi->paket?->min_age_target }}&ndash;{{ $distribusi->paket?->max_age_target }} Bulan</strong></div>
                <div class="text-slate-600">
                    Nutrisi / Paket: <strong>{{ $distribusi->paket?->total_energi_kcal }} kkal</strong>
                    (P: {{ $distribusi->paket?->total_protein }}g, L: {{ $distribusi->paket?->total_lemak }}g, K: {{ $distribusi->paket?->total_karbohidrat }}g)
                </div>
                @if ($distribusi->catatan)
                    <div class="text-slate-600 pt-1">Catatan: <em>{{ $distribusi->catatan }}</em></div>
                @endif
            </div>
        </div>
    </div>

    <!-- Batch FEFO Deduction Audit Table -->
    <x-table-card>
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Rincian Pemotongan Stok Gudang (Metode FEFO)</h3>
                <p class="text-[11px] text-slate-500">Jejak audit batch stok gudang yang dikurangi otomatis saat distribusi dicatat (KF-33).</p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-teal-50 text-teal-800 text-xs font-bold border border-teal-200">
                {{ $distribusi->detailDistribusiStok->count() }} Batch Terpotong
            </span>
        </div>

        <x-data-table>
            <x-slot:head>
                <tr>
                    <th scope="col" class="py-3 px-4 text-center w-12">No</th>
                    <th scope="col" class="py-3 px-4">Nama Bahan PMT</th>
                    <th scope="col" class="py-3 px-4 text-center">Nomor Batch</th>
                    <th scope="col" class="py-3 px-4">Kedaluwarsa (ED)</th>
                    <th scope="col" class="py-3 px-4 text-right">Jumlah Diambil</th>
                </tr>
            </x-slot:head>

            @forelse ($distribusi->detailDistribusiStok as $idx => $detail)
                <tr class="hover:bg-slate-50/70">
                    <td class="py-3 px-4 text-center text-xs text-slate-400">{{ $idx + 1 }}</td>
                    <td class="py-3 px-4 font-semibold text-slate-900 text-xs sm:text-sm">
                        {{ $detail->stok?->barang?->nama ?? 'Bahan PMT' }}
                    </td>
                    <td class="py-3 px-4 text-center">
                        <span class="inline-block px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-800 border border-indigo-200 font-mono text-xs font-bold">
                            {{ $detail->stok?->no_batch ?? '-' }}
                        </span>
                    </td>
                    <td class="py-3 px-4 text-xs text-slate-600">
                        {{ $detail->stok?->exp_date?->translatedFormat('d M Y') ?? '-' }}
                    </td>
                    <td class="py-3 px-4 text-right font-bold text-slate-900 text-xs sm:text-sm">
                        {{ number_format((float) $detail->jumlah_diambil, 2, ',', '.') }}
                        <span class="text-xs font-normal text-slate-500">{{ $detail->stok?->barang?->unit_type }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-8 text-center text-xs text-slate-400">
                        Tidak ada pemotongan stok gudang pada catatan distribusi ini.
                    </td>
                </tr>
            @endforelse
        </x-data-table>
    </x-table-card>

    <!-- Digital Signature Canvas Card (KF-34) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-6 space-y-4 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Tanda Tangan Digital Penerima (KF-34)</h3>
                <p class="text-[11px] text-slate-500">Tanda tangan ini akan otomatis dicetak di dalam dokumen Berita Acara Serah Terima (BAST) PDF.</p>
            </div>
            @if ($distribusi->signature_data)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Sudah Ditandatangani
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                    Belum Ada Tanda Tangan Digital
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-center space-y-2">
                <span class="text-[11px] font-bold text-slate-500 uppercase block">Tanda Tangan Tersimpan</span>
                @if ($distribusi->signature_data)
                    <img src="{{ $distribusi->signature_data }}" alt="Tanda Tangan Penerima" class="max-h-32 mx-auto bg-white rounded-lg border border-slate-200 p-2">
                @else
                    <div class="h-32 flex items-center justify-center text-xs text-slate-400 bg-white rounded-lg border border-dashed border-slate-300">
                        Belum ada tanda tangan digital tersimpan
                    </div>
                @endif
                <span class="text-xs font-semibold text-slate-700 block">{{ $distribusi->balita?->orangTua?->name ?? 'Orang Tua / Wali' }}</span>
            </div>

            @can('access-module', ['distribusi_pmt', 'edit'])
            <form method="POST" action="{{ route('pmt.distribusi.signature', $distribusi) }}" id="detailSignatureForm" class="space-y-3">
                @csrf
                @method('PATCH')
                <input type="hidden" name="signature_data" id="detailSignatureInput">

                <div class="flex items-center justify-between">
                    <label class="text-xs font-bold text-slate-700">Bubuhkan / Perbarui Tanda Tangan pada Canvas</label>
                    <button type="button" onclick="clearDetailSignature()" class="text-[11px] font-semibold text-rose-600 hover:underline">
                        Hapus Canvas
                    </button>
                </div>

                <canvas id="detailSignatureCanvas" width="420" height="140"
                        class="w-full h-36 bg-white border-2 border-dashed border-slate-300 rounded-xl cursor-crosshair touch-none"></canvas>

                <button type="submit"
                        class="px-4 py-2 bg-[#0f766e] hover:bg-[#0d6e60] text-white text-xs font-bold rounded-xl shadow-xs transition-all">
                    Simpan Tanda Tangan Digital
                </button>
            </form>
            @endcan
        </div>
    </div>

</div>

@push('scripts')
<script>
    (function () {
        const canvas = document.getElementById('detailSignatureCanvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        const input = document.getElementById('detailSignatureInput');
        const form = document.getElementById('detailSignatureForm');
        let drawing = false;
        let hasStrokes = false;

        ctx.strokeStyle = '#0f172a';
        ctx.lineWidth = 2.2;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';

        function getPos(e) {
            const rect = canvas.getBoundingClientRect();
            const scaleX = canvas.width / rect.width;
            const scaleY = canvas.height / rect.height;
            const clientX = e.touches ? e.touches[0].clientX : e.clientX;
            const clientY = e.touches ? e.touches[0].clientY : e.clientY;
            return {
                x: (clientX - rect.left) * scaleX,
                y: (clientY - rect.top) * scaleY
            };
        }

        function start(e) {
            drawing = true;
            hasStrokes = true;
            const pos = getPos(e);
            ctx.beginPath();
            ctx.moveTo(pos.x, pos.y);
            if (e.cancelable) e.preventDefault();
        }

        function move(e) {
            if (!drawing) return;
            const pos = getPos(e);
            ctx.lineTo(pos.x, pos.y);
            ctx.stroke();
            if (e.cancelable) e.preventDefault();
        }

        function stop() {
            if (!drawing) return;
            drawing = false;
            if (hasStrokes) {
                input.value = canvas.toDataURL('image/png');
            }
        }

        canvas.addEventListener('mousedown', start);
        canvas.addEventListener('mousemove', move);
        window.addEventListener('mouseup', stop);
        canvas.addEventListener('touchstart', start, { passive: false });
        canvas.addEventListener('touchmove', move, { passive: false });
        window.addEventListener('touchend', stop);

        window.clearDetailSignature = function () {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            input.value = '';
            hasStrokes = false;
        };

        form.addEventListener('submit', function (e) {
            if (!hasStrokes || !input.value) {
                e.preventDefault();
                alert('Silakan bubuhkan tanda tangan digital pada area canvas terlebih dahulu.');
            }
        });
    })();
</script>
@endpush
@endsection
