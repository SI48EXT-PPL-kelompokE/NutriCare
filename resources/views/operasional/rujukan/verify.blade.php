<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keaslian Surat Rujukan - NutriCare</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8F9FF] min-h-screen text-slate-800 flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-3xl border border-slate-200 shadow-xl p-6 sm:p-8 space-y-6">
        <!-- Logo / App Header -->
        <div class="text-center space-y-1">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-teal-50 text-teal-700 font-extrabold text-xl mb-1 shadow-2xs">
                NC
            </div>
            <h1 class="text-lg font-extrabold text-[#0B1C30]">NutriCare Digital Health</h1>
            <p class="text-xs text-slate-400">Layanan Verifikasi Dokumen Rujukan Resmi</p>
        </div>

        @if($surat)
            <!-- Valid Document Banner -->
            <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 text-center space-y-2">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-emerald-100 text-emerald-700 mb-1">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <h2 class="text-sm font-bold text-emerald-900">DOKUMEN RESMI TERVERIFIKASI</h2>
                <p class="text-xs text-emerald-700">Surat rujukan ini tercatat secara sah dan otentik dalam basis data sistem pelayanan NutriCare.</p>
            </div>

            <!-- Detail Verifikasi -->
            <div class="space-y-3 divide-y divide-slate-100 text-xs">
                <div class="pt-2 flex justify-between items-center">
                    <span class="text-slate-400">Nomor Surat</span>
                    <span class="font-mono font-bold text-teal-800">{{ $surat->nomor_surat }}</span>
                </div>
                <div class="pt-2 flex justify-between items-center">
                    <span class="text-slate-400">Faskes Tujuan</span>
                    <span class="font-semibold text-slate-800 text-right">{{ $surat->faskes_tujuan }}</span>
                </div>
                <div class="pt-2 flex justify-between items-center">
                    <span class="text-slate-400">Tenaga Medis Penerbit</span>
                    <span class="font-semibold text-slate-800">{{ $surat->nakes?->name ?? 'Tenaga Medis' }}</span>
                </div>
                <div class="pt-2 flex justify-between items-center">
                    <span class="text-slate-400">Tanggal Diterbitkan</span>
                    <span class="font-semibold text-slate-700">{{ $surat->created_at->format('d F Y, H:i') }} WIB</span>
                </div>
                <div class="pt-2 flex justify-between items-center">
                    <span class="text-slate-400">Status Tindak Lanjut</span>
                    @if($surat->status_follow_up === 'selesai')
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Selesai</span>
                    @elseif($surat->status_follow_up === 'proses')
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">Dalam Proses</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Belum Diproses</span>
                    @endif
                </div>
            </div>
        @else
            <!-- Invalid / Not Found Document Banner -->
            <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 text-center space-y-2">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-rose-100 text-rose-700 mb-1">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </div>
                <h2 class="text-sm font-bold text-rose-900">DOKUMEN TIDAK VALID / TIDAK DITEMUKAN</h2>
                <p class="text-xs text-rose-700">Kode QR ini tidak ditemukan. Periksa kembali kode pada surat rujukan.</p>
            </div>

            <div class="text-center text-xs text-slate-400 space-y-1">
                <span>Kode yang dipindai:</span>
                <p class="font-mono text-[11px] text-slate-600 bg-slate-100 p-2 rounded-xl break-all">{{ $code }}</p>
            </div>
        @endif

        <div class="pt-4 border-t border-slate-100 text-center">
            <p class="text-[10px] text-slate-400">&copy; {{ date('Y') }} NutriCare Puskesmas Terpadu. Seluruh hak cipta dilindungi.</p>
        </div>
    </div>
</body>
</html>
