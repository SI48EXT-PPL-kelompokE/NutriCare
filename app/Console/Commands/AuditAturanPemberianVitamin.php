<?php

namespace App\Console\Commands;

use App\Models\PemberianVitamin;
use App\Services\AturanPemberianVitaminService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class AuditAturanPemberianVitamin extends Command
{
    protected $signature = 'vitamin:audit-aturan';

    protected $description = 'Laporkan catatan vitamin yang tidak sesuai aturan saat ini.';

    public function handle(AturanPemberianVitaminService $service): int
    {
        $jumlahCatatan = 0;
        $jumlahPelanggaran = [
            'bulan' => 0,
            'usia' => 0,
            'kapsul' => 0,
        ];
        $contoh = [];

        PemberianVitamin::query()
            ->with('balita')
            ->chunkById(200, function ($catatan) use ($service, &$jumlahCatatan, &$jumlahPelanggaran, &$contoh): void {
                foreach ($catatan as $pemberian) {
                    $jumlahCatatan++;
                    if ($pemberian->balita === null) {
                        continue;
                    }

                    $pelanggaran = $service->audit(
                        $pemberian->jenis_vit,
                        CarbonImmutable::parse($pemberian->date, config('app.timezone')),
                        $pemberian->balita->birth_date,
                        $pemberian->dosis
                    );

                    foreach (array_keys($pelanggaran) as $aturan) {
                        $jumlahPelanggaran[$aturan]++;
                    }

                    if ($pelanggaran !== [] && count($contoh) < 10) {
                        $contoh[] = sprintf(
                            'ID %d | %s | %s | %s | %s',
                            $pemberian->id,
                            $pemberian->balita->name,
                            $pemberian->jenis_vit,
                            $pemberian->date->format('Y-m-d'),
                            implode('; ', array_values($pelanggaran))
                        );
                    }
                }
            });

        $this->info('Audit aturan vitamin (laporan saja; data tidak diubah).');
        $this->line("Jumlah catatan: {$jumlahCatatan}");
        $this->line("Pelanggaran bulan: {$jumlahPelanggaran['bulan']}");
        $this->line("Pelanggaran usia: {$jumlahPelanggaran['usia']}");
        $this->line("Pelanggaran kapsul: {$jumlahPelanggaran['kapsul']}");
        $this->line('Contoh pelanggaran (maksimal 10):');

        if ($contoh === []) {
            $this->line('Tidak ada pelanggaran.');
        } else {
            foreach ($contoh as $baris) {
                $this->line($baris);
            }
        }

        return self::SUCCESS;
    }
}
