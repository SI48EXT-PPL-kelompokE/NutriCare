@extends('layouts.app')

@section('title', 'Jadwal Agenda Posyandu')

@push('styles')
<style>
    .posyandu-calendar {
        container: posyandu-calendar / inline-size;
        min-width: 0;
        padding: clamp(1rem, 2vw, 1.5rem);
        border: 1px solid #dbe3ec;
        border-radius: 1rem;
        background: #fff;
        color: #0f172a;
    }

    .posyandu-calendar__bar,
    .posyandu-calendar__controls,
    .posyandu-calendar__group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .5rem;
    }

    .posyandu-calendar__bar {
        justify-content: space-between;
        gap: .75rem 1rem;
    }

    .posyandu-calendar__bar + .posyandu-calendar__bar {
        margin-top: .875rem;
        padding-top: .875rem;
        border-top: 1px solid #e2e8f0;
    }

    .posyandu-calendar__label { font-size: .875rem; font-weight: 650; }

    .posyandu-calendar__period {
        font-size: clamp(1.125rem, 3cqi, 1.5rem);
        font-weight: 750;
        letter-spacing: -.02em;
        line-height: 1.25;
    }

    .posyandu-calendar__button,
    .posyandu-calendar__select {
        min-height: 2.625rem;
        padding: .5rem 1rem;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        background: #fff;
        color: #334155;
        font-size: .8125rem;
        font-weight: 600;
    }

    .posyandu-calendar__select { max-width: 100%; appearance: auto; }

    .posyandu-calendar__button {
        display: inline-flex;
        min-width: 2.5rem;
        align-items: center;
        justify-content: center;
        line-height: 1.25;
    }

    .posyandu-calendar__button:hover { background: #f1f5f9; }

    .posyandu-calendar__button[aria-pressed="true"] {
        border-color: #99f6e4;
        background: #f0fdfa;
        color: #115e59;
    }

    .posyandu-calendar :is(a, button, select):focus-visible {
        outline: 2px solid #0f766e;
        outline-offset: 2px;
    }

    .posyandu-calendar__notice {
        margin-top: .75rem;
        padding: .625rem .75rem;
        border-radius: .5rem;
        background: #fff7ed;
        color: #9a3412;
        font-size: .8125rem;
    }

    .agenda-filter { display: flex; flex-wrap: wrap; align-items: center; gap: .625rem; }
    .agenda-filter select,
    .agenda-filter button {
        min-height: 2.625rem;
        padding: .5rem 1rem;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        background: #fff;
        color: #0f172a;
        font-size: .875rem;
    }
    .agenda-filter button { border-color: #008f82; background: #008f82; color: #fff; font-weight: 650; }
    .agenda-filter button:hover { background: #00776d; }
    .agenda-status {
        display: inline-flex;
        align-items: center;
        min-height: 1.75rem;
        padding: .25rem .7rem;
        border: 1px solid #86efac;
        border-radius: 999px;
        background: #ecfdf5;
        color: #047857;
        font-size: .75rem;
        font-weight: 600;
    }
    .agenda-status--cancelled,
    .agenda-status--finished { border-color: #cbd5e1; background: #f1f5f9; color: #475569; }

    #posyanduCalendar {
        --fc-border-color: #e2e8f0;
        --fc-page-bg-color: #fff;
        --fc-today-bg-color: #f0fdfa;
        --fc-list-event-hover-bg-color: #f0fdfa;
        margin-top: .875rem;
        font-size: .8125rem;
    }

    #posyanduCalendar .fc-scrollgrid,
    #posyanduCalendar .fc-list {
        overflow: hidden;
        border-radius: .625rem;
    }

    #posyanduCalendar .fc-col-header-cell,
    #posyanduCalendar .fc-list-day th { background: #f8fafc; }

    #posyanduCalendar .fc-col-header-cell-cushion,
    #posyanduCalendar .fc-daygrid-day-number {
        padding: .45rem;
        color: #475569;
        font-size: .75rem;
        font-weight: 650;
    }

    #posyanduCalendar .fc-daygrid-day.fc-day-today .fc-daygrid-day-number {
        margin: .25rem;
        padding: .2rem .45rem;
        border-radius: .375rem;
        background: #0f766e;
        color: #fff;
    }

    #posyanduCalendar .fc-daygrid-day-frame { min-height: 5.5rem; }
    #posyanduCalendar .fc-daygrid-day { transition: background-color .15s ease; }
    #posyanduCalendar .fc-daygrid-day:hover { background: #f8fafc; }

    #posyanduCalendar .fc-daygrid-block-event {
        margin: .2rem .35rem;
        border: 0;
        border-left: 3px solid #0f766e;
        border-radius: .4rem;
        background: #e0f2f1;
    }

    #posyanduCalendar .fc-daygrid-block-event.posyandu-calendar__event--cancelled { background: #f1f5f9; border-left-color: #94a3b8; }

    #posyanduCalendar .fc-daygrid-block-event .fc-event-main {
        padding: .3rem .4rem;
        color: #134e4a;
    }

    #posyanduCalendar .posyandu-calendar__event--cancelled .fc-event-main { color: #334155; }
    #posyanduCalendar .fc-daygrid-block-event .fc-event-main-frame { display: block; }
    #posyanduCalendar .fc-daygrid-block-event .fc-event-time { font-size: .6875rem; }

    #posyanduCalendar .fc-daygrid-block-event .fc-event-title {
        display: -webkit-box;
        overflow: hidden;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        font-size: .75rem;
        font-weight: 500;
        line-height: 1.4;
        overflow-wrap: anywhere;
        white-space: normal;
    }

    #posyanduCalendar .fc-daygrid-more-link {
        color: #115e59;
        font-size: .6875rem;
        font-weight: 650;
    }

    #posyanduCalendar .fc-list-event-title { overflow-wrap: anywhere; }

    .agenda-list > div:first-child h2 { font-size: 1rem; line-height: 1.5; }
    .agenda-list > div:first-child p { font-size: .75rem; }
    .agenda-list .agenda-filter :is(select, button) { height: 2.625rem; font-size: .8125rem; }
    .agenda-card { padding: 1.125rem; border-radius: .875rem; box-shadow: 0 1px 2px rgb(15 23 42 / .035); }
    .agenda-card:hover { border-color: #99d5cc; }
    .agenda-card h3 { margin-top: .75rem; font-size: .875rem; line-height: 1.5; font-weight: 650; }
    .agenda-card > p { margin-top: .375rem; font-size: .8125rem; line-height: 1.5; }
    .agenda-card > div:first-child { font-size: .6875rem; }
    .agenda-card > div:last-child { margin-top: 1rem; padding-top: .75rem; font-size: .6875rem; }
    .agenda-card .agenda-status { min-height: 1.5rem; padding: .15rem .6rem; font-size: .6875rem; }
    .agenda-card > div:last-child a { display: inline-flex; align-items: center; min-height: 2rem; padding: .25rem .625rem; border: 1px solid #e2e8f0; border-radius: 999px; text-decoration: none; }
    .agenda-card > div:last-child a:hover { background: #f0fdfa; border-color: #99d5cc; }

    @container posyandu-calendar (max-width: 28rem) {
        .posyandu-calendar__controls { width: 100%; justify-content: space-between; }
        #posyanduCalendar .fc-daygrid-day-frame { min-height: 3rem; }
        #posyanduCalendar .fc-daygrid-block-event .fc-event-time { display: none; }
        #posyanduCalendar .fc-list-event > td { padding-inline: .375rem; }
    }
</style>
@endpush

@section('content')
<div class="space-y-6">
    <!-- Breadcrumbs -->
    <div class="flex items-center gap-2 text-xs font-medium text-slate-400">
        <a href="{{ route('jadwal.index') }}" class="hover:text-slate-600">Jadwal & Rujukan</a>
        <span>/</span>
        <span class="text-slate-700 font-semibold">Kalender & Agenda</span>
    </div>

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-xs">
        <div>
            <h1 class="text-2xl font-extrabold text-[#0B1C30] tracking-tight">Jadwal Agenda Posyandu</h1>
            <p class="text-xs text-[#6D7A77] mt-1">Kelola kalender kegiatan, alokasi tenaga kesehatan penanggung jawab, dan kuota pengunjung posyandu.</p>
        </div>

        <div class="flex shrink-0 items-center gap-3">
            @can('create', App\Models\JadwalPosyandu::class)
            <a href="{{ route('jadwal.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition-all hover:bg-teal-700 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Jadwal</span>
            </a>
            @endcan
        </div>
    </div>

    <!-- Subnavigation Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200 text-xs font-semibold text-slate-500 pb-px">
        <a href="{{ route('jadwal.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-xl text-[#00685F] font-bold border-b-2 border-[#00685F] bg-white transition-colors">
            <svg class="w-4 h-4 text-[#00685F]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <span>Kalender & Agenda</span>
        </a>

        @can('viewAny', App\Models\Presensi::class)
        <a href="{{ route('presensi.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-xl hover:text-slate-700 hover:bg-slate-50 transition-colors">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>Presensi & Antrean Hari Ini</span>
        </a>
        @endcan

        <a href="{{ route('reservasi.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-xl hover:text-slate-700 hover:bg-slate-50 transition-colors">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            <span>Reservasi Kunjungan</span>
        </a>

        @can('viewAny', App\Models\SuratRujukan::class)
        <a href="{{ route('rujukan.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-xl hover:text-slate-700 hover:bg-slate-50 transition-colors">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <span>Surat Rujukan</span>
        </a>
        @endcan
    </div>

    <!-- Flash Notifications -->
    @if(session('success'))
    <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-xs font-semibold flex items-center justify-between">
        <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold">&times;</button>
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 text-xs">
        <div class="font-bold mb-1">Terjadi kesalahan:</div>
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <section class="posyandu-calendar" aria-labelledby="posyanduCalendarHeading">
        <div class="posyandu-calendar__bar">
            <h2 id="posyanduCalendarHeading" class="posyandu-calendar__label">Kalender Kegiatan Posyandu</h2>
            <div class="posyandu-calendar__group">
                <label for="filterNakes" class="posyandu-calendar__label">Tenaga kesehatan</label>
                <select id="filterNakes" class="posyandu-calendar__select">
                    <option value="">Semua nakes</option>
                    @foreach($nakesList as $nakes)
                        <option value="{{ $nakes->id }}">{{ $nakes->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="posyandu-calendar__bar">
            <h3 id="posyanduCalendarPeriod" class="posyandu-calendar__period" aria-live="polite"></h3>
            <div class="posyandu-calendar__controls">
                <div class="posyandu-calendar__group" role="group" aria-label="Navigasi periode">
                    <button type="button" class="posyandu-calendar__button" data-calendar-action="prev" aria-label="Periode sebelumnya">‹</button>
                    <button type="button" class="posyandu-calendar__button" data-calendar-action="next" aria-label="Periode berikutnya">›</button>
                    <button type="button" class="posyandu-calendar__button" data-calendar-action="today">Hari ini</button>
                </div>
                <div class="posyandu-calendar__group" role="group" aria-label="Tampilan kalender">
                    <button type="button" class="posyandu-calendar__button" data-calendar-view="dayGridMonth" aria-pressed="false">Bulan</button>
                    <button type="button" class="posyandu-calendar__button" data-calendar-view="listWeek" aria-pressed="false">Minggu</button>
                </div>
            </div>
        </div>

        <p id="posyanduCalendarNotice" class="posyandu-calendar__notice" role="status" hidden></p>
        <div id="posyanduCalendar"
             data-feed-url="{{ route('jadwal.feed') }}"
             data-detail-url="{{ route('jadwal.show', ['jadwal' => '__agenda__']) }}"></div>
    </section>

    <!-- Agenda list -->
    <section class="agenda-list space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Daftar Seluruh Jadwal Agenda</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $jadwalList->total() }} jadwal pada status ini</p>
            </div>
            <form method="GET" action="{{ route('jadwal.index') }}" class="agenda-filter">
                <select name="status" aria-label="Filter status jadwal">
                    <option value="aktif" @selected($agendaStatus === 'aktif')>Aktif</option>
                    <option value="selesai" @selected($agendaStatus === 'selesai')>Selesai</option>
                    <option value="dibatalkan" @selected($agendaStatus === 'dibatalkan')>Dibatalkan</option>
                    <option value="semua" @selected($agendaStatus === 'semua')>Semua status</option>
                </select>
                <button type="submit">Filter</button>
            </form>
        </div>

        <div class="grid gap-3 md:grid-cols-2">
            @forelse($jadwalList as $item)
                <article class="agenda-card flex h-full flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="font-semibold text-slate-500">{{ $item->date?->translatedFormat('d F Y') ?? '-' }}</span>
                        <span class="agenda-status {{ $item->status === 'dibatalkan' ? 'agenda-status--cancelled' : ($item->status === 'selesai' ? 'agenda-status--finished' : '') }}">
                            {{ $item->status === 'aktif' ? 'Aktif' : ($item->status === 'selesai' ? 'Selesai' : 'Dibatalkan') }}
                        </span>
                    </div>
                    <h3 class="mt-3 text-base font-bold leading-6 text-slate-900">
                        <a href="{{ route('jadwal.show', $item) }}" class="hover:text-teal-700">{{ $item->judul }}</a>
                    </h3>
                    <p class="mt-2 text-sm font-medium text-teal-800">{{ substr($item->hour, 0, 5) }}–{{ substr($item->jam_selesai, 0, 5) }} WIB</p>
                    <p class="mt-2 break-words text-sm leading-5 text-slate-600">{{ $item->location }}</p>
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 text-xs text-slate-500">
                        <span>{{ $item->penanggungJawab?->name ?? 'Nakes belum ditentukan' }} <span class="mx-1 text-slate-300">•</span> Kuota {{ $item->kuota_jadwal }}</span>
                        <div class="flex items-center gap-3 font-semibold">
                            @can('update', $item)
                                <a href="{{ route('jadwal.edit', $item) }}" class="text-slate-600 hover:underline">Ubah</a>
                            @endcan
                            <a href="{{ route('jadwal.show', $item) }}" class="text-teal-700 hover:underline">Lihat detail</a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 md:col-span-2">Belum ada jadwal kegiatan posyandu.</div>
            @endforelse
        </div>

        @if($jadwalList->hasPages())
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">{{ $jadwalList->links() }}</div>
        @endif
    </section>
</div>

<!-- Modal Detail Event Kalender -->
<div id="eventDetailModal" class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-100 animate-in fade-in duration-150 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <span id="modalStatusBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold"></span>
            <button type="button" onclick="closeEventModal()" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
        </div>
        <div>
            <h3 id="modalEventTitle" class="text-base font-extrabold text-[#0B1C30]"></h3>
        </div>
        <div class="space-y-2.5 text-xs text-slate-600">
            <div class="flex items-start gap-2">
                <svg class="w-4 h-4 text-slate-400 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span id="modalEventTime"></span>
            </div>
            <div class="flex items-start gap-2">
                <svg class="w-4 h-4 text-slate-400 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span id="modalEventLocation"></span>
            </div>
            <div class="flex items-start gap-2">
                <svg class="w-4 h-4 text-slate-400 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                <span>Nakes: <strong id="modalEventNakes" class="text-slate-800"></strong></span>
            </div>
            <div class="flex items-start gap-2">
                <svg class="w-4 h-4 text-slate-400 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <span>Kuota: <strong id="modalEventKuota" class="text-slate-800"></strong> balita</span>
            </div>
        </div>
        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
            <button type="button" onclick="closeEventModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition-colors">Tutup</button>
            <a id="modalDetailBtn" href="#" class="px-4 py-2 bg-[#00685F] hover:bg-[#00524B] text-white font-bold rounded-xl text-xs transition-colors">Buka Halaman Detail</a>
        </div>
    </div>
</div>

<!-- FullCalendar 6 Script -->
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const calendarEl = document.getElementById('posyanduCalendar');
        const filterNakesEl = document.getElementById('filterNakes');
        const periodEl = document.getElementById('posyanduCalendarPeriod');
        const noticeEl = document.getElementById('posyanduCalendarNotice');
        const navigationButtons = document.querySelectorAll('[data-calendar-action]');
        const viewButtons = document.querySelectorAll('[data-calendar-view]');

        if (!window.FullCalendar) {
            noticeEl.textContent = 'Kalender tidak dapat dibuka. Jadwal tersedia pada daftar di bawah.';
            noticeEl.hidden = false;
            return;
        }

        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: window.matchMedia('(max-width: 640px)').matches ? 'listWeek' : 'dayGridMonth',
            locale: 'id',
            headerToolbar: false,
            height: 'auto',
            fixedWeekCount: false,
            showNonCurrentDates: false,
            dayMaxEvents: 2,
            eventDisplay: 'block',
            eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
            noEventsText: 'Tidak ada jadwal pada minggu ini.',
            moreLinkContent: ({ num }) => '+' + num + ' lagi',
            datesSet: ({ view }) => {
                periodEl.textContent = view.title;
                viewButtons.forEach(button => {
                    button.setAttribute('aria-pressed', String(button.dataset.calendarView === view.type));
                });
            },
            eventClassNames: ({ event }) => event.extendedProps.status !== 'aktif'
                ? ['posyandu-calendar__event--cancelled'] : [],
            eventDidMount: ({ el, event }) => {
                el.title = event.title;
            },
            events: function(info, successCallback, failureCallback) {
                const url = new URL(calendarEl.dataset.feedUrl, window.location.origin);
                url.searchParams.append('start', info.startStr);
                url.searchParams.append('end', info.endStr);
                if (filterNakesEl.value) {
                    url.searchParams.append('nakes_id', filterNakesEl.value);
                }

                fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => {
                    if (!response.ok) throw new Error('Gagal memuat jadwal.');
                    return response.json();
                })
                .then(data => {
                    noticeEl.hidden = true;
                    successCallback(data.map(event => {
                        const cancelled = event.extendedProps.status !== 'aktif';

                        return {
                            ...event,
                            backgroundColor: event.extendedProps.status === 'aktif' ? '#e0f2f1' : '#e2e8f0',
                            borderColor: event.extendedProps.status === 'aktif' ? '#0f766e' : '#64748b',
                            url: calendarEl.dataset.detailUrl.replace('__agenda__', encodeURIComponent(event.id))
                        };
                    }));
                })
                .catch(error => {
                    noticeEl.textContent = 'Jadwal kalender gagal dimuat. Coba muat ulang halaman atau lihat daftar di bawah.';
                    noticeEl.hidden = false;
                    failureCallback(error);
                });
            },
            eventClick: function(info) {
                info.jsEvent.preventDefault();
                var props = info.event.extendedProps;

                document.getElementById('modalEventTitle').textContent = info.event.title;
                document.getElementById('modalEventTime').textContent = 
                    info.event.start.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) +
                    ' (' + info.event.start.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' - ' +
                    (info.event.end ? info.event.end.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '') + ' WIB)';
                document.getElementById('modalEventLocation').textContent = props.location || '-';
                document.getElementById('modalEventNakes').textContent = props.nakes_nama || '-';
                document.getElementById('modalEventKuota').textContent = props.kuota || '-';
                
                var badge = document.getElementById('modalStatusBadge');
                if (props.status === 'aktif') {
                    badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800';
                    badge.textContent = 'Jadwal Aktif';
                } else {
                    badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700';
                    badge.textContent = props.status === 'selesai' ? 'Selesai' : 'Dibatalkan';
                }

                document.getElementById('modalDetailBtn').href = info.event.url;
                
                var modal = document.getElementById('eventDetailModal');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        });

        calendar.render();

        navigationButtons.forEach(button => {
            button.addEventListener('click', () => calendar[button.dataset.calendarAction]());
        });

        viewButtons.forEach(button => {
            button.addEventListener('click', () => calendar.changeView(button.dataset.calendarView));
        });

        filterNakesEl.addEventListener('change', function() {
            calendar.refetchEvents();
        });
    });

    function closeEventModal() {
        var modal = document.getElementById('eventDetailModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endsection
