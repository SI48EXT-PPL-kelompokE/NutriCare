<?php

namespace App\Http\Controllers;

use App\Models\Balita;
use App\Services\ImunisasiScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JadwalImunisasiController extends Controller
{
    public function show(Balita $balita, ImunisasiScheduleService $service): View
    {
        Gate::authorize('lihatJadwal', $balita);

        $balita->load('orangTua');
        $hasil = $service->susun($balita, CarbonImmutable::today());
        $riwayatKosong = ! $balita->imunisasi()->exists();

        return view('imunisasi.jadwal', [
            'balita' => $balita,
            'jadwal' => $hasil,
            'riwayatKosong' => $riwayatKosong,
            'kelompokJadwal' => collect($hasil['item'])->groupBy(
                fn (array $item): string => $item['usia_bulan'] === 0
                    ? 'Saat lahir'
                    : "{$item['usia_bulan']} bulan"
            ),
        ]);
    }
}
