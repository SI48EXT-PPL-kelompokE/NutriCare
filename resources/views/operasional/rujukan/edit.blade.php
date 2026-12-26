@extends('layouts.app')

@section('title', 'Perbarui Surat Rujukan - ' . $rujukan->nomor_surat)

@push('styles')
<style>
    .rujukan-edit {
        container: rujukan-edit / inline-size;
        max-width: 64rem;
        margin-inline: auto;
        min-width: 0;
        color: #0f172a;
    }

    .rujukan-edit__back {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        min-height: 2.5rem;
        color: #0f766e;
        font-size: .875rem;
        font-weight: 600;
    }

    .rujukan-edit__back:hover {
        color: #115e59;
        text-decoration: underline;
        text-underline-offset: .2em;
    }

    .rujukan-edit__heading {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .5rem 1rem;
        padding-block: .375rem 1.125rem;
    }

    .rujukan-edit h1 {
        font-size: clamp(1.375rem, 4cqi, 1.875rem);
        font-weight: 750;
        line-height: 1.2;
        letter-spacing: -.025em;
    }

    .rujukan-edit__number {
        padding: .375rem .625rem;
        border: 1px solid #99f6e4;
        border-radius: .5rem;
        background: #f0fdfa;
        color: #115e59;
        font: 600 .75rem/1.25 ui-monospace, monospace;
        overflow-wrap: anywhere;
    }

    .rujukan-edit__layout {
        display: grid;
        grid-template-areas: "summary" "form";
        gap: 1rem;
        align-items: start;
    }

    .rujukan-edit__card {
        min-width: 0;
        padding: clamp(1rem, 3cqi, 1.5rem);
        border: 1px solid #dbe3ec;
        border-radius: .875rem;
        background: #fff;
    }

    .rujukan-edit__summary { grid-area: summary; }
    .rujukan-edit__form { grid-area: form; }

    .rujukan-edit h2 {
        margin-bottom: 1rem;
        font-size: 1rem;
        font-weight: 700;
    }

    .rujukan-edit__summary dl {
        display: grid;
        gap: .75rem;
        margin: 0;
    }

    .rujukan-edit__summary dl > div + div {
        padding-top: .75rem;
        border-top: 1px solid #e2e8f0;
    }

    .rujukan-edit__summary dt,
    .rujukan-edit__summary dd:last-child {
        color: #475569;
        font-size: .75rem;
    }

    .rujukan-edit__summary dd {
        margin: 0;
        overflow-wrap: anywhere;
    }

    .rujukan-edit__summary dd:first-of-type {
        margin-block: .2rem;
        font-size: .875rem;
        font-weight: 600;
    }

    .rujukan-edit__field + .rujukan-edit__field { margin-top: 1rem; }

    .rujukan-edit__field label {
        display: block;
        margin-bottom: .375rem;
        font-size: .875rem;
        font-weight: 600;
    }

    .rujukan-edit__field label span,
    .rujukan-edit__error { color: #be123c; }

    .rujukan-edit__field :is(input, textarea, select) {
        display: block;
        box-sizing: border-box;
        width: 100%;
        min-height: 2.75rem;
        padding: .625rem .75rem;
        border: 1px solid #cbd5e1;
        border-radius: .5rem;
        background: #fff;
        color: #0f172a;
        font-size: .875rem;
    }

    .rujukan-edit__field textarea { resize: vertical; }
    .rujukan-edit__field select { appearance: auto; }

    .rujukan-edit__field [aria-invalid="true"] { border-color: #e11d48; }

    .rujukan-edit__error {
        margin-top: .375rem;
        font-size: .75rem;
    }

    .rujukan-edit__actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: .625rem;
        margin-top: 1.25rem;
        padding-top: 1rem;
        border-top: 1px solid #e2e8f0;
    }

    .rujukan-edit__button {
        box-sizing: border-box;
        display: inline-flex;
        min-height: 2.75rem;
        align-items: center;
        justify-content: center;
        gap: .5rem;
        padding: .625rem 1rem;
        border: 1px solid #cbd5e1;
        border-radius: .5rem;
        background: #fff;
        color: #334155;
        font-size: .875rem;
        font-weight: 650;
        line-height: 1.25;
        text-align: center;
    }

    .rujukan-edit__button:hover { background: #f1f5f9; }

    .rujukan-edit__button--primary {
        border-color: #00685f;
        background: #00685f;
        color: #fff;
    }

    .rujukan-edit__button--primary:hover {
        border-color: #115e59;
        background: #115e59;
    }

    .rujukan-edit__button svg,
    .rujukan-edit__back svg {
        width: 1rem;
        height: 1rem;
        flex: none;
    }

    .rujukan-edit :is(a, button, input, textarea, select):focus-visible {
        outline: 2px solid #0f766e;
        outline-offset: 2px;
    }

    @container rujukan-edit (min-width: 45rem) {
        .rujukan-edit__layout {
            grid-template-columns: minmax(0, 1fr) 15.5rem;
            grid-template-areas: "form summary";
        }
    }

    @container rujukan-edit (max-width: 28rem) {
        .rujukan-edit__actions > * { flex: 1 1 auto; }
    }
</style>
@endpush

@section('content')
<div class="rujukan-edit">
    <a href="{{ route('rujukan.show', $rujukan) }}" class="rujukan-edit__back">
        <svg aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m7 7-7-7 7-7"/>
        </svg>
        Kembali ke Detail
    </a>

    <header class="rujukan-edit__heading">
        <h1>Perbarui Surat Rujukan</h1>
        <span class="rujukan-edit__number">{{ $rujukan->nomor_surat }}</span>
    </header>

    <div class="rujukan-edit__layout">
        <aside aria-labelledby="ringkasan-surat" class="rujukan-edit__card rujukan-edit__summary">
            <h2 id="ringkasan-surat">Ringkasan surat</h2>
            <dl>
                <div>
                    <dt>Balita</dt>
                    <dd>{{ $rujukan->balita?->name ?? '-' }}</dd>
                    <dd>JK: {{ $rujukan->balita?->jenis_kelamin ?? '-' }} · Lahir: {{ $rujukan->balita?->birth_date?->format('d M Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt>Orang tua / wali</dt>
                    <dd>{{ $rujukan->balita?->orangTua?->name ?? '-' }}</dd>
                    <dd>NIK: {{ $rujukan->balita?->orangTua?->nik ?? '-' }}</dd>
                </div>
                <div>
                    <dt>Tenaga kesehatan penerbit</dt>
                    <dd>{{ $rujukan->nakes?->name ?? '-' }}</dd>
                    <dd>{{ $rujukan->created_at->format('d M Y, H:i') }} WIB</dd>
                </div>
            </dl>
        </aside>

        <form method="POST" action="{{ route('rujukan.update', $rujukan) }}" aria-labelledby="data-rujukan" class="rujukan-edit__card rujukan-edit__form">
            @csrf
            @method('PUT')

            <h2 id="data-rujukan">Data rujukan</h2>

            <div class="rujukan-edit__field">
                <label for="faskes_tujuan">Fasilitas Kesehatan Tujuan <span aria-hidden="true">*</span></label>
                <input type="text" name="faskes_tujuan" id="faskes_tujuan" value="{{ old('faskes_tujuan', $rujukan->faskes_tujuan) }}" required
                    @error('faskes_tujuan') aria-invalid="true" aria-describedby="faskes-tujuan-error" @enderror>
                @error('faskes_tujuan')
                    <p id="faskes-tujuan-error" class="rujukan-edit__error">{{ $message }}</p>
                @enderror
            </div>

            <div class="rujukan-edit__field">
                <label for="alasan">Alasan Rujukan / Diagnosis Medis <span aria-hidden="true">*</span></label>
                <textarea name="alasan" id="alasan" rows="4" required
                    @error('alasan') aria-invalid="true" aria-describedby="alasan-error" @enderror>{{ old('alasan', $rujukan->alasan) }}</textarea>
                @error('alasan')
                    <p id="alasan-error" class="rujukan-edit__error">{{ $message }}</p>
                @enderror
            </div>

            <div class="rujukan-edit__field">
                <label for="status_follow_up">Status Tindak Lanjut <span aria-hidden="true">*</span></label>
                <select name="status_follow_up" id="status_follow_up" required
                    @error('status_follow_up') aria-invalid="true" aria-describedby="status-follow-up-error" @enderror>
                    <option value="belum" {{ old('status_follow_up', $rujukan->status_follow_up) === 'belum' ? 'selected' : '' }}>Belum diproses</option>
                    <option value="proses" {{ old('status_follow_up', $rujukan->status_follow_up) === 'proses' ? 'selected' : '' }}>Dalam proses</option>
                    <option value="selesai" {{ old('status_follow_up', $rujukan->status_follow_up) === 'selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
                @error('status_follow_up')
                    <p id="status-follow-up-error" class="rujukan-edit__error">{{ $message }}</p>
                @enderror
            </div>

            <div class="rujukan-edit__actions">
                <a href="{{ route('rujukan.show', $rujukan) }}" class="rujukan-edit__button">Batal</a>
                <button type="submit" class="rujukan-edit__button rujukan-edit__button--primary">
                    <svg aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
