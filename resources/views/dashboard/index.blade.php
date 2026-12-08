@extends('layouts.admin')

@section('title', 'Dashboard KPI & Grafik')

@section('content')
<div class="space-y-6 w-full">

    <!-- Header & Filter Periode (Gambar 8 Mockup Proposal) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Dashboard</h1>
            <p class="text-xs text-slate-500 mt-1">
                Puskesmas Kecamatan Sukajadi &middot; Periode Aktif {{ $activePeriodLabel }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center">
                <label for="periode" class="sr-only">Periode Dashboard</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2z"/>
                        </svg>
                    </span>
                    <select
                        name="periode"
                        id="periode"
                        onchange="this.form.submit()"
                        class="appearance-none bg-white border border-slate-200 hover:border-slate-300 text-slate-700 text-xs font-semibold rounded-xl pl-9 pr-9 py-2.5 shadow-2xs focus:outline-none focus:ring-2 focus:ring-teal-600/25 focus:border-teal-600 transition-colors"
                    >
                        @foreach ($periodOptions as $value => $label)
                            <option value="{{ $value }}" @selected($selectedPeriod === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-slate-400">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </span>
                </div>
            </form>

            @can('access-module', ['laporan', 'create'])
                <a
                    href="{{ route('dashboard.export.pdf', ['periode' => $selectedPeriod]) }}"
                    id="btnExportDashboardPdf"
                    class="inline-flex items-center gap-2 px-3.5 py-2.5 bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold rounded-xl shadow-2xs transition-colors"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Ekspor PDF</span>
                </a>
                <a
                    href="{{ route('dashboard.export.excel', ['periode' => $selectedPeriod]) }}"
                    id="btnExportDashboardExcel"
                    class="inline-flex items-center gap-2 px-3.5 py-2.5 bg-white hover:bg-emerald-50 border border-emerald-600/40 text-emerald-800 text-xs font-bold rounded-xl shadow-2xs transition-colors"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-6m3 6V7m3 10v-4m4 8H5a2 2 0 01-2-2V5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Ekspor Excel</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- 4 Kartu KPI Strategis -->
    <section aria-label="Ringkasan Indikator Kinerja Utama" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- KPI 1: Balita Terdaftar -->
        <article class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <p class="text-xs font-semibold text-slate-500">Balita Terdaftar</p>
                <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 inline-flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-6 8a6 6 0 0 1 12 0"/>
                    </svg>
                </span>
            </div>
            <p class="text-3xl font-extrabold text-slate-900 tracking-tight mt-3">
                {{ number_format($kpi['total_balita'], 0, ',', '.') }}
            </p>
            <p class="text-[11px] font-semibold text-teal-700 mt-3 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 17l6-6 4 4 8-8m0 0h-5m5 0v5"/>
                </svg>
                <span>+{{ $kpi['balita_baru_bulan_ini'] }} balita baru terdaftar bulan ini</span>
            </p>
        </article>

        <!-- KPI 2: Perlu Perhatian Khusus -->
        <article class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <p class="text-xs font-semibold text-slate-500">Perlu Perhatian Khusus</p>
                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold shrink-0">
                    {{ number_format($kpi['perhatian_persen'], 1) }}% Balita
                </span>
            </div>
            <p class="text-3xl font-extrabold text-slate-900 tracking-tight mt-3">
                {{ number_format($kpi['perhatian_khusus'], 0, ',', '.') }}
            </p>
            <p class="text-[11px] font-medium text-slate-500 mt-3 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-orange-700 inline-block shrink-0"></span>
                <span>Risiko stunting &amp; gizi kurang</span>
            </p>
        </article>

        <!-- KPI 3: Kehadiran Posyandu -->
        <article class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <p class="text-xs font-semibold text-slate-500">Kehadiran Posyandu</p>
                <span class="w-7 h-7 rounded-lg bg-sky-50 text-sky-700 inline-flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
                    </svg>
                </span>
            </div>
            <p class="text-3xl font-extrabold text-slate-900 tracking-tight mt-3">
                {{ number_format($kpi['kehadiran_persen'], 1) }}%
            </p>
            <p class="text-[11px] text-slate-500 mt-3">
                Target SPM: <strong class="font-bold text-slate-700">{{ number_format($kpi['target_spm_persen'], 1) }}%</strong>
                &middot; {{ $kpi['presensi_catatan'] }}
            </p>
        </article>

        <!-- KPI 4: Ketersediaan Stok PMT -->
        <article class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <p class="text-xs font-semibold text-slate-500">Ketersediaan Stok PMT</p>
                <span class="px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold shrink-0">
                    {{ $kpi['stok_pmt_badge'] }}
                </span>
            </div>
            <p class="text-3xl font-extrabold text-slate-900 tracking-tight mt-3">
                {{ number_format($kpi['stok_pmt_paket'], 0, ',', '.') }}
                <span class="text-sm font-medium text-slate-500">paket</span>
            </p>
            <p class="text-[11px] font-medium text-slate-500 mt-3">
                {{ $kpi['stok_pmt_keterangan'] }}
            </p>
        </article>
    </section>

    <!-- Visualisasi Grafik (Chart.js) -->
    <section aria-label="Grafik Tren dan Distribusi Status Gizi" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Line/Area Chart: Tren Status Gizi Balita -->
        <div class="lg:col-span-8 bg-white border border-slate-200/90 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                    <h2 class="text-sm font-bold text-slate-900">Tren Status Gizi Balita (6 Bulan Terakhir)</h2>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] font-semibold text-slate-700">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-teal-700"></span>
                            <span>Gizi Baik ({{ number_format($distribution['items'][0]['percent'], 1) }}%)</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-slate-500"></span>
                            <span>Berisiko ({{ number_format($distribution['items'][1]['percent'], 1) }}%)</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-orange-800"></span>
                            <span>Stunting ({{ number_format($distribution['items'][2]['percent'], 1) }}%)</span>
                        </span>
                    </div>
                </div>

                <div class="relative h-64 w-full">
                    <canvas
                        id="trendGiziChart"
                        aria-label="Grafik garis tren status gizi balita selama 6 bulan terakhir"
                        data-chart="{{ json_encode($trendChart) }}"
                    ></canvas>
                </div>
            </div>

            <div class="pt-4 mt-5 border-t border-slate-100">
                <p class="text-xs font-bold text-teal-800">{{ $trendChart['summary_text'] }}</p>
            </div>
        </div>

        <!-- Doughnut Chart: Distribusi Status Gizi -->
        <div class="lg:col-span-4 bg-white border border-slate-200/90 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Distribusi Status Gizi</h2>
                        <p class="text-[11px] text-slate-400 mt-0.5">
                            Total {{ number_format($distribution['total'], 0, ',', '.') }} balita terpantau
                        </p>
                    </div>
                    <span class="text-slate-400" title="Distribusi status gizi balita aktif berdasarkan pengukuran terakhir">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 3.055A9.001 9.001 0 1 0 20.945 13H11V3.055Z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.488 9H15V3.512A9.025 9.025 0 0 1 20.488 9Z"/>
                        </svg>
                    </span>
                </div>

                <div class="relative h-44 w-full my-4 flex items-center justify-center">
                    <canvas
                        id="distribusiGiziChart"
                        aria-label="Grafik donat proporsi distribusi status gizi balita"
                        data-chart="{{ json_encode($distribution['chart']) }}"
                    ></canvas>
                    <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="text-xl font-extrabold text-slate-900 leading-none">
                            {{ number_format($distribution['total'], 0, ',', '.') }}
                        </span>
                        <span class="text-[11px] text-slate-400 mt-1">Balita</span>
                    </div>
                </div>

                <div class="space-y-2">
                    @foreach ($distribution['items'] as $item)
                        <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-slate-50/80 border border-slate-100 text-xs">
                            <span class="inline-flex items-center gap-2 text-slate-700 font-medium">
                                <span class="w-2 h-2 rounded-full {{ $item['dot'] }} shrink-0"></span>
                                <span>{{ $item['label'] }}</span>
                            </span>
                            <span class="font-bold {{ $item['text'] }} tabular-nums">
                                {{ number_format($item['count'], 0, ',', '.') }}
                                <span class="text-[11px] font-normal text-slate-400">({{ number_format($item['percent'], 1) }}%)</span>
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between text-[11px]">
                <span class="text-slate-400">Batas Target WHO: {{ $distribution['who_target'] }}</span>
                <span class="font-bold text-teal-800">{{ $distribution['who_status'] }}</span>
            </div>
        </div>
    </section>

    <!-- Tabel Kasus Perlu Tindak Lanjut -->
    <section aria-label="Kasus Perlu Tindak Lanjut" class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <h2 class="text-sm font-bold text-slate-900">Kasus Perlu Tindak Lanjut</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-semibold">
                    {{ $kpi['perhatian_khusus'] }} kasus teridentifikasi
                </span>
            </div>

            @php
                $allCasesUrl = auth()->user()?->can('access-module', ['kms', 'view'])
                    ? route('kms.index')
                    : (Route::has('rujukan.index') ? route('rujukan.index') : '#');
            @endphp
            <a href="{{ $allCasesUrl }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-teal-800 hover:text-teal-900 transition-colors">
                <span>Lihat semua kasus</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                </svg>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50/80 border-b border-slate-200 text-slate-400 uppercase font-bold text-[10px] tracking-wider">
                    <tr>
                        <th scope="col" class="px-6 py-3.5">NAMA BALITA</th>
                        <th scope="col" class="px-4 py-3.5">USIA</th>
                        <th scope="col" class="px-4 py-3.5">STATUS</th>
                        <th scope="col" class="px-4 py-3.5">POSYANDU</th>
                        <th scope="col" class="px-4 py-3.5">TINDAK LANJUT</th>
                        <th scope="col" class="px-6 py-3.5 text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($followUpCases as $case)
                        @php
                            if (!empty($case['rujukan_id']) && Route::has('rujukan.show')) {
                                $actionUrl = route('rujukan.show', $case['rujukan_id']);
                                $actionLabel = 'Pantau Rujukan';
                            } elseif (!empty($case['balita_id']) && Route::has('rujukan.create')) {
                                $actionUrl = route('rujukan.create', ['balita_id' => $case['balita_id']]);
                                $actionLabel = 'Rujuk / Pantau';
                            } else {
                                $actionUrl = Route::has('kms.show') && !empty($case['kms_id']) ? route('kms.show', $case['kms_id']) : '#';
                                $actionLabel = 'Lihat KMS';
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-6 py-4">
                                <span class="font-bold text-slate-900 block">{{ $case['nama'] }}</span>
                                <span class="text-[11px] text-slate-400 block mt-0.5">NIK: {{ $case['nik'] }}</span>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-slate-700 font-medium">
                                {{ $case['usia'] }}
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if ($case['status_tone'] === 'danger')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                        <span>{{ $case['status'] }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                        <span>{{ $case['status'] }}</span>
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-slate-700">
                                {{ $case['posyandu'] }}
                            </td>
                            <td class="px-4 py-4 text-slate-700 max-w-xs leading-relaxed">
                                {{ $case['tindak_lanjut'] }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <a
                                    href="{{ $actionUrl }}"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-teal-50 border border-slate-200 hover:border-teal-300 text-teal-800 text-[11px] font-bold rounded-lg transition-colors"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 17 17 7m0 0H9m8 0v8"/>
                                    </svg>
                                    <span>{{ $actionLabel }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-xs text-slate-400">
                                Tidak ada balita dengan status berisiko atau stunting pada periode yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-[11px] text-slate-500">
            <span class="inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4m0 4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
                </svg>
                <span>Data diperbarui secara otomatis setiap kader menyelesaikan penimbangan Posyandu</span>
            </span>
            <span class="font-medium text-slate-500">
                Menampilkan {{ count($followUpCases) }} dari {{ $kpi['perhatian_khusus'] }} balita berisiko
            </span>
        </div>
    </section>

</div>
@endsection

@push('scripts')
    @vite('resources/js/pages/dashboard-chart.js')
@endpush
