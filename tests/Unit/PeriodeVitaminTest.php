<?php

namespace Tests\Unit;

use App\Models\PemberianVitamin;
use Tests\TestCase;

class PeriodeVitaminTest extends TestCase
{
    public function test_periode_mengikuti_bulan_tanggal_kalender_dan_label_indonesia(): void
    {
        $kasus = [
            '2026-02-01' => '2026-02',
            '2026-02-28' => '2026-02',
            '2024-02-29' => '2024-02',
            '2025-12-31' => '2025-12',
            '2026-01-01' => '2026-01',
        ];

        foreach ($kasus as $tanggal => $periode) {
            $this->assertSame($periode, PemberianVitamin::periodeDariTanggal($tanggal));
        }

        $this->assertSame('Feb 2026', PemberianVitamin::labelPeriode('2026-02-01'));
    }

    public function test_konfigurasi_mempunyai_tiga_jenis_unik_dan_pilihan_cepat_hanya_vitamin_a(): void
    {
        $jenis = config('vitamin.jenis');

        $this->assertCount(3, $jenis);
        $this->assertSame(['Vitamin A', 'Tablet Fe', 'Obat Cacing'], array_column($jenis, 'nama'));
        $this->assertCount(3, array_unique(array_column($jenis, 'nama')));
        $this->assertSame(
            ['100.000 IU (kapsul biru)', '200.000 IU (kapsul merah)'],
            $jenis[0]['contoh_dosis']
        );
        $this->assertArrayNotHasKey('contoh_dosis', $jenis[1]);
        $this->assertArrayNotHasKey('contoh_dosis', $jenis[2]);
    }
}
