<?php

namespace App\Console\Commands;

use App\Models\Imunisasi;
use App\Services\ImunisasiScheduleService;
use Illuminate\Console\Command;

class SelaraskanLabelImunisasiCommand extends Command
{
    protected $signature = 'imunisasi:selaraskan-label {--apply : Terapkan label baru ke data}';

    protected $description = 'Tinjau dan selaraskan label legacy imunisasi yang jelas';

    public function handle(): int
    {
        $perubahan = [];
        foreach (config('imunisasi.alias_legacy', []) as $labelLama => $kode) {
            $labelBaru = ImunisasiScheduleService::labelUntukKode($kode);
            if ($labelBaru === null || $labelLama === $labelBaru) {
                continue;
            }

            $jumlah = Imunisasi::query()->where('jenis_vaksin', $labelLama)->count();
            if ($jumlah > 0) {
                $perubahan[] = [$labelLama, $labelBaru, $jumlah];
            }
        }

        $this->info($this->option('apply') ? 'MODE: APPLY' : 'MODE: DRY-RUN (tidak mengubah database)');
        $this->table(['Label lama', 'Label baru', 'Jumlah'], $perubahan);
        $total = array_sum(array_column($perubahan, 2));
        $this->info("Total catatan yang cocok: {$total}");

        if (! $this->option('apply')) {
            $this->comment('Gunakan --apply untuk menerapkan penyelarasan.');
            return self::SUCCESS;
        }

        $diubah = 0;
        foreach ($perubahan as [$labelLama, $labelBaru]) {
            $diubah += Imunisasi::query()
                ->where('jenis_vaksin', $labelLama)
                ->update(['jenis_vaksin' => $labelBaru]);
        }

        $this->info("Catatan berhasil diselaraskan: {$diubah}");

        return self::SUCCESS;
    }
}
