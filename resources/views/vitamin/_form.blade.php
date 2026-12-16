@php
    $tanggalAwal = old('date', $vitamin?->date?->format('Y-m-d') ?? $tanggalDefault ?? now()->format('Y-m-d'));
    $jenisAwal = old('jenis_vit', $vitamin?->jenis_vit ?? '');
    $dosisAwal = old('dosis', $vitamin?->dosis ?? '');
    $balitaAwal = old('balita_id', $vitamin?->balita_id ?? $balitaIdTerpilih ?? '');
@endphp

<form
    data-aturan='@json($aturanVitamin)'
    data-tanggal-lahir='@json($tanggalLahirBalita)'
    data-ringkasan='@json($ringkasanAturan)'
    method="POST"
    action="{{ $vitamin ? route('vitamin.update', $vitamin) : route('vitamin.store') }}"
    x-data="{
        jenis: @js($jenisAwal),
        date: @js($tanggalAwal),
        dosis: @js($dosisAwal),
        balitaId: @js((string) $balitaAwal),
        aturan: {},
        tanggalLahirBalita: {},
        ringkasanAturan: {},
        init() {
            this.aturan = JSON.parse(this.$el.dataset.aturan);
            this.tanggalLahirBalita = JSON.parse(this.$el.dataset.tanggalLahir);
            this.ringkasanAturan = JSON.parse(this.$el.dataset.ringkasan);
        },
        ringkasanAktif() {
            return this.ringkasanAturan[this.jenis] || 'Tidak ada pembatasan interval untuk jenis ini.';
        },
        usiaSaatTanggal() {
            const lahir = this.tanggalLahirBalita[this.balitaId];
            if (!lahir || !this.date) return null;
            const [tahunLahir, bulanLahir, hariLahir] = lahir.split('-').map(Number);
            const [tahunTanggal, bulanTanggal, hariTanggal] = this.date.split('-').map(Number);
            if ([tahunLahir, bulanLahir, hariLahir, tahunTanggal, bulanTanggal, hariTanggal].some(Number.isNaN)) return null;
            let usia = (tahunTanggal - tahunLahir) * 12 + bulanTanggal - bulanLahir;
            const hariUlangTahun = Math.min(hariLahir, new Date(tahunTanggal, bulanTanggal, 0).getDate());
            if (hariTanggal < hariUlangTahun) usia--;
            return Math.max(0, usia);
        },
        get peringatanAturan() {
            const aturanJenis = this.aturan[this.jenis];
            if (!aturanJenis || !this.balitaId || !this.date) return false;
            const usia = this.usiaSaatTanggal();
            if (usia === null) return false;
            const bulan = Number(this.date.slice(5, 7));
            const bulanTidakSesuai = Array.isArray(aturanJenis.bulan_pemberian)
                && aturanJenis.bulan_pemberian.length > 0
                && !aturanJenis.bulan_pemberian.includes(bulan);
            const usiaTidakSesuai = (aturanJenis.usia_min_bulan !== undefined && usia < aturanJenis.usia_min_bulan)
                || (aturanJenis.usia_maks_bulan !== undefined && usia > aturanJenis.usia_maks_bulan);
            return bulanTidakSesuai || usiaTidakSesuai;
        }
    }"
    x-init="$nextTick(() => $el.querySelector('[aria-invalid=true]')?.focus())"
    class="space-y-4"
>
    @csrf
    @if($vitamin)
        @method('PUT')
    @endif

    <x-form.group>
        <x-form.label for="balita_id" required>Balita</x-form.label>
        <x-form.select id="balita_id" name="balita_id" x-on:change="balitaId = $event.target.value" aria-invalid="{{ $errors->has('balita_id') ? 'true' : 'false' }}" required>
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
        <x-form.select id="jenis_vit" name="jenis_vit" x-on:change="jenis = $event.target.value" aria-invalid="{{ $errors->has('jenis_vit') ? 'true' : 'false' }}" required>
            <option value="">-- Pilih Jenis --</option>
            @foreach($jenisVitamin as $jenis)
                <option value="{{ $jenis['nama'] }}" @selected($jenisAwal === $jenis['nama'])>{{ $jenis['nama'] }}</option>
            @endforeach
        </x-form.select>
        <x-form.error name="jenis_vit" />
        <p class="mt-1 text-xs text-slate-500">Satu jenis hanya dapat dicatat satu kali per bulan untuk satu balita.</p>
        <p x-show="jenis" x-cloak aria-live="polite" class="mt-1 text-xs text-slate-600" x-text="ringkasanAktif()"></p>
    </x-form.group>

    <x-form.group>
        <x-form.label for="date" required>Tanggal Pemberian</x-form.label>
        <x-form.input
            type="date"
            id="date"
            name="date"
            x-model="date"
            max="{{ now()->format('Y-m-d') }}"
            aria-invalid="{{ $errors->has('date') ? 'true' : 'false' }}"
            required
            :value="$tanggalAwal" />
        <x-form.error name="date" />
        <p class="mt-1 text-xs text-slate-500">
            Periode: <span class="font-semibold text-slate-700" x-text="date ? new Date(date + 'T00:00:00').toLocaleDateString('id-ID', { month: 'short', year: 'numeric' }) : '-'"></span>
        </p>
        <div x-show="peringatanAturan" x-cloak role="alert" class="mt-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
            Perhatian: tanggal ini tidak sesuai aturan dan akan ditolak saat disimpan.
        </div>
    </x-form.group>

    <x-form.group>
        <x-form.label for="dosis" required>Dosis</x-form.label>
        <x-form.input
            type="text"
            id="dosis"
            name="dosis"
            x-model="dosis"
            maxlength="100"
            aria-invalid="{{ $errors->has('dosis') ? 'true' : 'false' }}"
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
