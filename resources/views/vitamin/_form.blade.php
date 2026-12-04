@php
    $tanggalAwal = old('date', $vitamin?->date?->format('Y-m-d') ?? $tanggalDefault ?? now()->format('Y-m-d'));
    $jenisAwal = old('jenis_vit', $vitamin?->jenis_vit ?? '');
    $dosisAwal = old('dosis', $vitamin?->dosis ?? '');
    $balitaAwal = old('balita_id', $vitamin?->balita_id ?? $balitaIdTerpilih ?? '');
@endphp

<form
    method="POST"
    action="{{ $vitamin ? route('vitamin.update', $vitamin) : route('vitamin.store') }}"
    x-data="{ jenis: @js($jenisAwal), date: @js($tanggalAwal), dosis: @js($dosisAwal) }"
    class="space-y-4"
>
    @csrf
    @if($vitamin)
        @method('PUT')
    @endif

    <x-form.group>
        <x-form.label for="balita_id" required>Balita</x-form.label>
        <x-form.select id="balita_id" name="balita_id" required>
            <option value="">-- Pilih Balita --</option>
            @foreach($balita as $anak)
                <option value="{{ $anak->id }}" @selected((string) $balitaAwal === (string) $anak->id)>
                    {{ $anak->name }} - {{ $anak->orangTua?->name ?? 'Orang Tua Tidak Diketahui' }} ({{ $anak->usia_bulan }} bulan)
                </option>
            @endforeach
        </x-form.select>
        <x-form.error name="balita_id" />
    </x-form.group>

    <x-form.group>
        <x-form.label for="jenis_vit" required>Jenis Vitamin &amp; Suplemen</x-form.label>
        <x-form.select id="jenis_vit" name="jenis_vit" x-on:change="jenis = $event.target.value" required>
            <option value="">-- Pilih Jenis --</option>
            @foreach($jenisVitamin as $jenis)
                <option value="{{ $jenis['nama'] }}" @selected($jenisAwal === $jenis['nama'])>{{ $jenis['nama'] }}</option>
            @endforeach
        </x-form.select>
        <x-form.error name="jenis_vit" />
    </x-form.group>

    <x-form.group>
        <x-form.label for="date" required>Tanggal Pemberian</x-form.label>
        <x-form.input
            type="date"
            id="date"
            name="date"
            x-model="date"
            max="{{ now()->format('Y-m-d') }}"
            required
            :value="$tanggalAwal" />
        <x-form.error name="date" />
        <p class="mt-1 text-xs text-slate-500">
            Periode: <span class="font-semibold text-slate-700" x-text="date ? new Date(date + 'T00:00:00').toLocaleDateString('id-ID', { month: 'short', year: 'numeric' }) : '-'"></span>
        </p>
    </x-form.group>

    <x-form.group>
        <x-form.label for="dosis" required>Dosis</x-form.label>
        <x-form.input
            type="text"
            id="dosis"
            name="dosis"
            x-model="dosis"
            maxlength="100"
            placeholder="Isi dosis sesuai arahan petugas kesehatan"
            required
            :value="$dosisAwal" />
        <x-form.error name="dosis" />
        <div x-show="jenis === 'Vitamin A'" x-cloak class="mt-2 space-y-2">
            <p class="text-xs text-slate-600">Pilihan cepat hanya pintasan. Pilih kapsul sesuai usia balita menurut arahan petugas kesehatan.</p>
            <div class="flex flex-wrap gap-2">
                @foreach(($jenisVitamin[0]['contoh_dosis'] ?? []) as $contohDosis)
                    <button type="button" data-dosis="{{ $contohDosis }}" x-on:click="dosis = $el.dataset.dosis" class="inline-flex min-h-11 items-center rounded-lg border border-teal-200 bg-teal-50 px-3 text-xs font-semibold text-teal-800 hover:bg-teal-100">{{ $contohDosis }}</button>
                @endforeach
            </div>
        </div>
        <p x-show="jenis !== 'Vitamin A'" x-cloak class="mt-2 text-xs text-slate-600">Isi sesuai arahan petugas kesehatan.</p>
    </x-form.group>

    @if($vitamin)
        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
            <p class="text-xs font-semibold text-slate-600">Petugas pencatat</p>
            <p class="mt-1 text-sm text-slate-800">{{ $vitamin->petugas?->name ?? '-' }}</p>
            <p class="mt-1 text-xs text-slate-500">Petugas asli tidak berubah saat catatan diperbarui.</p>
        </div>
    @endif

    <div class="flex flex-wrap gap-2 pt-2">
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-teal-700 px-5 text-sm font-semibold text-white hover:bg-teal-800">Simpan</button>
        <a href="{{ route('vitamin.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-slate-100 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-200">Batal</a>
    </div>
</form>
