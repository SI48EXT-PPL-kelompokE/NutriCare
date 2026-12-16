<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Imunisasi;
use App\Models\Balita;
use App\Models\User;
use App\Http\Resources\BalitaResource;
use App\Services\ImunisasiScheduleService;
use Carbon\CarbonImmutable;

class ImunisasiSeeder extends Seeder
{
    public function run(): void
    {
        $faker = \Faker\Factory::create('id_ID');
        
        $petugasIds = User::whereHas('role', function($q) {
            $q->whereIn('name_role', ['Nakes / Bidan', 'Kader Posyandu']);
        })->pluck('id')->toArray();

        $balitas = Balita::all();
        $totalImunisasi = 0;

        foreach ($balitas as $balita) {
            $umurBulan = BalitaResource::calculateUsiaBulan($balita->birth_date);
            $aturanLayak = collect(ImunisasiScheduleService::jadwal())
                ->filter(fn (array $item): bool => $item['usia_bulan'] <= $umurBulan)
                ->sortBy('urutan')
                ->take(rand(2, 4));

            foreach ($aturanLayak as $aturan) {
                $tanggal = CarbonImmutable::parse($balita->birth_date->format('Y-m-d'))
                    ->addMonthsNoOverflow($aturan['usia_bulan']);

                if ($tanggal->lte(now())) {
                    Imunisasi::create([
                        'balita_id' => $balita->id,
                        'user_id' => $faker->randomElement($petugasIds),
                        'jenis_vaksin' => $aturan['label'],
                        'tanggal' => $tanggal,
                        'no_batch' => 'BATCH-' . strtoupper($faker->bothify('??###')),
                    ]);
                    $totalImunisasi++;
                }
            }
        }

        $this->command->info("Imunisasi berhasil di-seed: {$totalImunisasi} imunisasi");
    }
}
