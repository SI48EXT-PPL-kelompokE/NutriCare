<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Http\Resources\BalitaResource;
use App\Models\Balita;
use App\Models\PemberianVitamin;
use App\Models\User;
use Carbon\CarbonImmutable;

class PemberianVitaminSeeder extends Seeder
{
    public function run(): void
    {
        $petugasIds = User::whereHas('role', function ($query) {
            $query->whereIn('name_role', ['Nakes / Bidan', 'Kader Posyandu']);
        })->pluck('id');

        if ($petugasIds->isEmpty()) {
            throw new \RuntimeException('Seeder vitamin membutuhkan setidaknya satu petugas Nakes atau Kader.');
        }

        $balitas = Balita::limit(30)->get(); // Hanya 30 balita untuk efisiensi
        $totalVitamin = 0;
        $aturan = config('vitamin.aturan.Vitamin A');
        $hariIni = CarbonImmutable::today(config('app.timezone'));

        foreach ($balitas as $balita) {
            if (rand(1, 100) > 70) {
                continue;
            }

            $bulanKandidat = collect(range(0, 24))
                ->map(fn (int $mundurBulan): CarbonImmutable => $hariIni->startOfMonth()->subMonths($mundurBulan))
                ->filter(fn (CarbonImmutable $bulan): bool => in_array($bulan->month, $aturan['bulan_pemberian'], true))
                ->shuffle();

            foreach ($bulanKandidat as $awalBulan) {
                $tanggalMulai = $awalBulan->max($balita->birth_date->startOfDay());
                $tanggalAkhir = $awalBulan->endOfMonth()->min($hariIni);

                if ($tanggalMulai->gt($tanggalAkhir)) {
                    continue;
                }

                if (PemberianVitamin::query()
                    ->where('balita_id', $balita->id)
                    ->where('jenis_vit', 'Vitamin A')
                    ->whereBetween('date', [
                        $awalBulan->startOfMonth()->toDateString(),
                        $awalBulan->endOfMonth()->toDateString(),
                    ])
                    ->exists()) {
                    continue;
                }

                $tanggalValid = [];
                $jumlahHari = (int) $tanggalMulai->diffInDays($tanggalAkhir);
                for ($hari = 0; $hari <= $jumlahHari; $hari++) {
                    $tanggal = $tanggalMulai->addDays($hari);
                    $usia = BalitaResource::calculateUsiaBulan($balita->birth_date, $tanggal);
                    if ($usia === null || $usia < $aturan['usia_min_bulan'] || $usia > $aturan['usia_maks_bulan']) {
                        continue;
                    }

                    $dosis = $this->dosisUntukUsia($aturan['kapsul'], $usia);
                    $tanggalValid[] = ['tanggal' => $tanggal, 'dosis' => $dosis];
                }

                if ($tanggalValid === []) {
                    continue;
                }

                $pilihan = fake()->randomElement($tanggalValid);
                PemberianVitamin::create([
                    'balita_id' => $balita->id,
                    'user_id' => $petugasIds->random(),
                    'jenis_vit' => 'Vitamin A',
                    'dosis' => $pilihan['dosis'],
                    'date' => $pilihan['tanggal'],
                ]);
                $totalVitamin++;
                break;
            }
        }

        $this->command->info("PemberianVitamin berhasil di-seed: {$totalVitamin} pemberian");
    }

    private function dosisUntukUsia(array $kapsul, int $usia): string
    {
        foreach ($kapsul as $nilaiDosis => $aturanKapsul) {
            if ($usia >= $aturanKapsul['usia_min_bulan'] && $usia <= $aturanKapsul['usia_maks_bulan']) {
                return $nilaiDosis;
            }
        }

        return 'Sesuai arahan petugas kesehatan';
    }
}
