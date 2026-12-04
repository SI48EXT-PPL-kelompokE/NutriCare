<?php

namespace Database\Factories;

use App\Models\Balita;
use App\Models\PemberianVitamin;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use RuntimeException;

/**
 * @extends Factory<PemberianVitamin>
 */
class PemberianVitaminFactory extends Factory
{
    protected $model = PemberianVitamin::class;

    private static array $reserved = [];

    public function definition(): array
    {
        $jenisPilihan = collect(config('vitamin.jenis', []))->shuffle();
        $balitaPilihan = Balita::query()->inRandomOrder()->limit(10)->get();
        if ($balitaPilihan->isEmpty()) {
            $balitaPilihan = collect([Balita::factory()->create()]);
        }

        $hariIni = CarbonImmutable::today(config('app.timezone'));

        foreach ($balitaPilihan as $balita) {
            foreach ($jenisPilihan as $jenis) {
                for ($mundurBulan = 0; $mundurBulan <= 24; $mundurBulan++) {
                    $awalBulan = $hariIni->startOfMonth()->subMonths($mundurBulan);
                    $akhirBulan = $awalBulan->endOfMonth()->min($hariIni);
                    $awalTanggal = $awalBulan->max($balita->birth_date->startOfDay());

                    if ($awalTanggal->gt($akhirBulan)) {
                        continue;
                    }

                    $periode = $awalBulan->format('Y-m');
                    $kunci = implode('|', [
                        config('database.connections.'.config('database.default').'.database'),
                        $balita->getKey(),
                        $jenis['nama'],
                        $periode,
                    ]);
                    if (isset(self::$reserved[$kunci]) || PemberianVitamin::query()
                        ->where('balita_id', $balita->getKey())
                        ->where('jenis_vit', $jenis['nama'])
                        ->where('periode', $periode)
                        ->exists()) {
                        continue;
                    }
                    self::$reserved[$kunci] = true;

                    $tanggal = CarbonImmutable::createFromTimestamp(
                        random_int($awalTanggal->startOfDay()->timestamp, $akhirBulan->startOfDay()->timestamp),
                        config('app.timezone')
                    );
                    $petugas = User::query()
                        ->whereHas('role', fn ($query) => $query->whereIn('name_role', ['Nakes / Bidan', 'Kader Posyandu']))
                        ->inRandomOrder()
                        ->first();

                    if (! $petugas) {
                        $role = Role::firstOrCreate(['name_role' => 'Nakes / Bidan']);
                        $petugas = User::factory()->create(['role_id' => $role->id]);
                    }

                    return [
                        'balita_id' => $balita->getKey(),
                        'user_id' => $petugas->getKey(),
                        'jenis_vit' => $jenis['nama'],
                        'dosis' => fake()->randomElement($jenis['contoh_dosis'] ?? ['Sesuai arahan petugas kesehatan']),
                        'date' => $tanggal,
                        'periode' => PemberianVitamin::periodeDariTanggal($tanggal),
                    ];
                }
            }
        }

        throw new RuntimeException('Tidak ada kombinasi balita, jenis, dan periode yang tersedia untuk factory vitamin.');
    }
}
