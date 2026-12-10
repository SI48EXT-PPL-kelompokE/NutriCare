@if(is_array($pemberianVitaminDuplikat ?? null))
    <aside class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950" aria-labelledby="judul-catatan-duplikat">
        <h3 id="judul-catatan-duplikat" class="font-bold">Catatan yang sudah ada</h3>
        <dl class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold text-amber-800">Tanggal</dt>
                <dd class="break-words">{{ $pemberianVitaminDuplikat['tanggal'] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-amber-800">Jenis</dt>
                <dd class="break-words">{{ $pemberianVitaminDuplikat['jenis_vit'] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-amber-800">Dosis</dt>
                <dd class="break-words">{{ $pemberianVitaminDuplikat['dosis'] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-amber-800">Periode</dt>
                <dd class="break-words">{{ $pemberianVitaminDuplikat['periode'] }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold text-amber-800">Petugas</dt>
                <dd class="break-words">{{ $pemberianVitaminDuplikat['petugas'] }}</dd>
            </div>
        </dl>
        <p class="mt-3">Jika ingin mengganti isi catatan, ubah catatan yang sudah ada.</p>
        <div class="mt-4 flex flex-col gap-2 sm:flex-row">
            <a href="{{ route('vitamin.show', $pemberianVitaminDuplikat['id']) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-amber-700 px-4 font-semibold text-amber-900 hover:bg-amber-100">Lihat catatan</a>
            <a href="{{ route('vitamin.edit', $pemberianVitaminDuplikat['id']) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-amber-700 px-4 font-semibold text-white hover:bg-amber-800">Ubah catatan itu</a>
        </div>
    </aside>
@endif
