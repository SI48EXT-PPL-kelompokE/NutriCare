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
        $hasil = $service->untukBalita($balita, CarbonImmutable::today());

        return view('imunisasi.jadwal', [
            'balita' => $balita,
            'jadwal' => $hasil,
            'kelompokJadwal' => collect($hasil['item'])->groupBy(
                fn (array $item): string => $item['usia_bulan'] === 0
                    ? 'Saat lahir'
                    : "{$item['usia_bulan']} bulan"
            ),
        ]);
    }
}
