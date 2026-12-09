<?php

namespace Database\Factories;

use App\Models\Balita;
use App\Models\PemberianVitamin;
use App\Models\Role;
use App\Models\User;
use App\Http\Resources\BalitaResource;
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
                $aturan = config('vitamin.aturan.'.$jenis['nama']);
                $bulanMundur = collect(range(0, 24))->shuffle();

                foreach ($bulanMundur as $mundurBulan) {
                    $awalBulan = $hariIni->startOfMonth()->subMonths($mundurBulan);
                    $akhirBulan = $awalBulan->endOfMonth()->min($hariIni);
                    $awalTanggal = $awalBulan->max($balita->birth_date->startOfDay());

                    if ($aturan !== null
                        && ! in_array($awalBulan->month, $aturan['bulan_pemberian'] ?? [], true)) {
                        continue;
                    }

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
                        ->whereBetween('date', [
                            $awalBulan->startOfMonth()->toDateString(),
                            $awalBulan->endOfMonth()->toDateString(),
                        ])
                        ->exists()) {
                        continue;
                    }
                    self::$reserved[$kunci] = true;

                    $tanggalValid = [];
                    $jumlahHari = (int) $awalTanggal->diffInDays($akhirBulan);
                    for ($hari = 0; $hari <= $jumlahHari; $hari++) {
                        $tanggal = $awalTanggal->addDays($hari);
                        $usia = BalitaResource::calculateUsiaBulan($balita->birth_date, $tanggal);
                        if ($usia === null || ! $this->usiaDiizinkan($aturan, $usia)) {
                            continue;
                        }

                        $tanggalValid[] = [
                            'tanggal' => $tanggal,
                            'dosis' => $this->dosisUntuk($jenis, $aturan, $usia),
                        ];
                    }

                    if ($tanggalValid === []) {
                        unset(self::$reserved[$kunci]);

                        continue;
                    }

                    $pilihan = fake()->randomElement($tanggalValid);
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
                        'dosis' => $pilihan['dosis'],
                        'date' => $pilihan['tanggal'],
                        'periode' => PemberianVitamin::periodeDariTanggal($pilihan['tanggal']),
                    ];
                }
            }
        }

        throw new RuntimeException('Tidak ada kombinasi balita, jenis, dan periode yang tersedia untuk factory vitamin.');
    }

    private function usiaDiizinkan(?array $aturan, int $usia): bool
    {
        if ($aturan === null || ! isset($aturan['usia_min_bulan'], $aturan['usia_maks_bulan'])) {
            return true;
        }

        return $usia >= $aturan['usia_min_bulan'] && $usia <= $aturan['usia_maks_bulan'];
    }

    private function dosisUntuk(array $jenis, ?array $aturan, int $usia): string
    {
        foreach ($aturan['kapsul'] ?? [] as $nilaiDosis => $kapsul) {
            if ($usia >= $kapsul['usia_min_bulan'] && $usia <= $kapsul['usia_maks_bulan']) {
                return $nilaiDosis;
            }
        }

        if ($aturan !== null && isset($aturan['kapsul'])) {
            return 'Sesuai arahan petugas kesehatan';
        }

        return fake()->randomElement($jenis['contoh_dosis'] ?? ['Sesuai arahan petugas kesehatan']);
    }
}
