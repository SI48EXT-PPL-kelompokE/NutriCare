<?php

namespace Database\Factories;

use App\Models\Balita;
use App\Models\User;
use App\Models\Imunisasi;
use App\Http\Resources\BalitaResource;
use App\Services\ImunisasiScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Imunisasi>
 */
class ImunisasiFactory extends Factory
{
    protected $model = Imunisasi::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $balita = Balita::inRandomOrder()->first() ?? Balita::factory()->create();
        
        $usiaBulan = BalitaResource::calculateUsiaBulan($balita->birth_date);
        $kandidat = collect(ImunisasiScheduleService::jadwal())
            ->where('dosis_ke', 1)
            ->filter(fn (array $item): bool => $item['usia_bulan'] <= $usiaBulan)
            ->values();
        $aturan = $kandidat->isNotEmpty()
            ? $kandidat->random()
            : ImunisasiScheduleService::jadwal()[0];
        $tanggalImunisasi = CarbonImmutable::parse($balita->birth_date->format('Y-m-d'))
            ->addMonthsNoOverflow($aturan['usia_bulan']);

        // Petugas: user dengan role nakes atau kader
        $petugas = User::whereHas('role', function($q) {
            $q->whereIn('name_role', ['Nakes / Bidan', 'Kader Posyandu']);
        })->inRandomOrder()->first() ?? User::factory()->create();

        return [
            'balita_id' => $balita->id,
            'user_id' => $petugas->id,
            'jenis_vaksin' => $aturan['label'],
            'tanggal' => $tanggalImunisasi,
            'no_batch' => fake()->optional(0.7)->regexify('BTC-[0-9]{8}'),
        ];
    }
}
