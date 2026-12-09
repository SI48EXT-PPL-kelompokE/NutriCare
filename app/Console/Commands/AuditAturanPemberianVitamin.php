<?php

namespace App\Console\Commands;

use App\Models\PemberianVitamin;
use App\Services\AturanPemberianVitaminService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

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

        $duplikatBerdasarkanTanggal = $this->duplikatBerdasarkanTanggal();
        $periodeTidakKonsisten = $this->periodeTidakKonsisten();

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

        $this->line("Grup duplikat berdasarkan bulan tanggal: {$duplikatBerdasarkanTanggal['jumlah']}");
        $this->line('Contoh grup duplikat berdasarkan bulan tanggal (maksimal 10):');
        if ($duplikatBerdasarkanTanggal['contoh']->isEmpty()) {
            $this->line('Tidak ada duplikat berdasarkan bulan tanggal.');
        } else {
            foreach ($duplikatBerdasarkanTanggal['contoh'] as $duplikat) {
                $this->line(sprintf(
                    'Balita %d | %s | %s | %d catatan',
                    $duplikat->balita_id,
                    $duplikat->jenis_vit,
                    $duplikat->bulan_tanggal,
                    $duplikat->jumlah
                ));
            }
        }

        $this->line("Periode tidak konsisten dengan tanggal: {$periodeTidakKonsisten['jumlah']}");
        $this->line('Contoh periode tidak konsisten (maksimal 10):');
        if ($periodeTidakKonsisten['contoh']->isEmpty()) {
            $this->line('Tidak ada periode tidak konsisten.');
        } else {
            foreach ($periodeTidakKonsisten['contoh'] as $catatan) {
                $this->line(sprintf(
                    'ID %d | Balita %d | %s | tanggal %s | periode %s',
                    $catatan->id,
                    $catatan->balita_id,
                    $catatan->jenis_vit,
                    $catatan->date,
                    $catatan->periode
                ));
            }
        }

        return self::SUCCESS;
    }

    private function duplikatBerdasarkanTanggal(): array
    {
        $bulanTanggal = "DATE_FORMAT(`date`, '%Y-%m')";
        $query = DB::table('pemberian_vitamin')
            ->select('balita_id', 'jenis_vit')
            ->selectRaw("{$bulanTanggal} AS bulan_tanggal, COUNT(*) AS jumlah")
            ->groupBy('balita_id', 'jenis_vit', DB::raw($bulanTanggal))
            ->havingRaw('COUNT(*) > 1')
            ->orderBy('balita_id')
            ->orderBy('jenis_vit')
            ->orderBy('bulan_tanggal');

        return [
            'jumlah' => DB::query()->fromSub(clone $query, 'duplikat')->count(),
            'contoh' => $query->limit(10)->get(),
        ];
    }

    private function periodeTidakKonsisten(): array
    {
        $query = DB::table('pemberian_vitamin')
            ->where(function ($builder): void {
                $builder->whereNull('periode')
                    ->orWhereRaw("periode <> DATE_FORMAT(`date`, '%Y-%m')");
            });

        return [
            'jumlah' => (clone $query)->count(),
            'contoh' => $query
                ->select('id', 'balita_id', 'jenis_vit', 'date', 'periode')
                ->orderBy('id')
                ->limit(10)
                ->get(),
        ];
    }
}
