<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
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

        $balitas = Balita::limit(30)->get(); // Hanya 30 balita untuk efisiensi
        $totalVitamin = 0;
        $dosisVitaminA = collect(config('vitamin.jenis', []))
            ->firstWhere('nama', 'Vitamin A')['contoh_dosis'] ?? [];

        foreach ($balitas as $balita) {
            if ($petugasIds->isEmpty()) {
                throw new \RuntimeException('Seeder vitamin membutuhkan setidaknya satu petugas Nakes atau Kader.');
            }

            if (CarbonImmutable::parse($balita->birth_date)->diffInMonths(now()) < 6 || rand(1, 100) > 70) {
                continue;
            }

            $bulanKandidat = collect(range(1, 6))->shuffle();
            foreach ($bulanKandidat as $mundurBulan) {
                $tanggalAwal = CarbonImmutable::now()->subMonths($mundurBulan)->startOfMonth();
                $tanggalMulai = $tanggalAwal->max($balita->birth_date->startOfDay());
                $tanggalAkhir = $tanggalAwal->endOfMonth()->min(CarbonImmutable::today());

                if ($tanggalMulai->gt($tanggalAkhir)) {
                    continue;
                }

                $tanggal = $tanggalMulai->addDays(rand(0, $tanggalAkhir->diffInDays($tanggalMulai)));
                $periode = PemberianVitamin::periodeDariTanggal($tanggal);
                if (PemberianVitamin::query()
                    ->where('balita_id', $balita->id)
                    ->where('jenis_vit', 'Vitamin A')
                    ->where('periode', $periode)
                    ->exists()) {
                    continue;
                }

                PemberianVitamin::create([
                    'balita_id' => $balita->id,
                    'user_id' => $petugasIds->random(),
                    'jenis_vit' => 'Vitamin A',
                    'dosis' => collect($dosisVitaminA)->random(),
                    'date' => $tanggal,
                ]);
                $totalVitamin++;
                break;
            }
        }

        $this->command->info("PemberianVitamin berhasil di-seed: {$totalVitamin} pemberian");
    }
}
