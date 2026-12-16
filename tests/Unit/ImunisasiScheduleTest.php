<?php

namespace Tests\Unit;

use App\Services\ImunisasiScheduleService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class ImunisasiScheduleTest extends TestCase
{
    public function test_jadwal_default_memuat_dua_puluh_label_unik_yang_tersedia_di_form(): void
    {
        config(['imunisasi.include_je' => false]);

        $jadwal = ImunisasiScheduleService::jadwal();
        $label = array_column($jadwal, 'label');
        $kode = array_column($jadwal, 'kode');

        $this->assertCount(20, $jadwal);
        $this->assertCount(20, array_unique($label));
        $this->assertCount(20, array_unique($kode));
        $this->assertSame($label, ImunisasiScheduleService::jenisVaksin());
    }

    public function test_opsi_je_menambahkan_satu_item_jadwal(): void
    {
        config(['imunisasi.include_je' => true]);

        $this->assertCount(21, ImunisasiScheduleService::jadwal());
        $this->assertSame('Japanese Encephalitis (JE)', ImunisasiScheduleService::labelUntukKode('je'));
    }

    public function test_tanggal_mulai_mengikuti_usia_dan_akhir_bulan(): void
    {
        $lahir = CarbonImmutable::parse('2026-01-10');
        $this->assertSame('2026-01-10', ImunisasiScheduleService::tanggalMulai($lahir, 0)->format('Y-m-d'));
        $this->assertSame('2026-02-10', ImunisasiScheduleService::tanggalMulai($lahir, 1)->format('Y-m-d'));
        $this->assertSame('2026-03-10', ImunisasiScheduleService::tanggalMulai($lahir, 2)->format('Y-m-d'));
        $this->assertSame('2026-04-10', ImunisasiScheduleService::tanggalMulai($lahir, 3)->format('Y-m-d'));
        $this->assertSame('2026-05-10', ImunisasiScheduleService::tanggalMulai($lahir, 4)->format('Y-m-d'));
        $this->assertSame('2026-10-10', ImunisasiScheduleService::tanggalMulai($lahir, 9)->format('Y-m-d'));
        $this->assertSame('2027-01-10', ImunisasiScheduleService::tanggalMulai($lahir, 12)->format('Y-m-d'));
        $this->assertSame('2027-07-10', ImunisasiScheduleService::tanggalMulai($lahir, 18)->format('Y-m-d'));
        $this->assertSame('2026-02-28', ImunisasiScheduleService::tanggalMulai(CarbonImmutable::parse('2026-01-31'), 1)->format('Y-m-d'));
        $this->assertSame('2024-02-29', ImunisasiScheduleService::tanggalMulai(CarbonImmutable::parse('2024-01-31'), 1)->format('Y-m-d'));
        $this->assertSame('2026-02-28', ImunisasiScheduleService::tanggalMulai(CarbonImmutable::parse('2025-11-30'), 3)->format('Y-m-d'));
    }

    public function test_tenggat_spesial_dan_toleransi_dapat_dikonfigurasi(): void
    {
        $lahir = CarbonImmutable::parse('2026-01-31');
        $jadwal = collect(ImunisasiScheduleService::jadwal())->keyBy('kode');

        $this->assertSame(
            '2026-02-07',
            ImunisasiScheduleService::tanggalTenggat($lahir, $lahir, $jadwal['hb0'])->format('Y-m-d')
        );
        $this->assertSame(
            '2026-02-28',
            ImunisasiScheduleService::tanggalTenggat($lahir, $lahir, $jadwal['bcg'])->format('Y-m-d')
        );
        $this->assertSame(
            '2026-01-31',
            ImunisasiScheduleService::tanggalTenggat(
                $lahir,
                CarbonImmutable::parse('2026-01-31'),
                ['usia_bulan' => 2]
            )->format('Y-m-d')
        );

        config(['imunisasi.toleransi_hari' => 45]);
        $this->assertSame(
            '2026-03-17',
            ImunisasiScheduleService::tanggalTenggat(
                $lahir,
                CarbonImmutable::parse('2026-01-31'),
                ['usia_bulan' => 2]
            )->format('Y-m-d')
        );
    }

    public function test_jarak_dosis_hanya_memperpanjang_jadwal_bila_dosis_sebelumnya_terlambat(): void
    {
        $lahir = CarbonImmutable::parse('2026-01-10');

        $this->assertSame(
            '2026-04-22',
            ImunisasiScheduleService::tanggalMulai($lahir, 3, CarbonImmutable::parse('2026-03-25'))->format('Y-m-d')
        );
        $this->assertSame(
            '2026-04-10',
            ImunisasiScheduleService::tanggalMulai($lahir, 3, CarbonImmutable::parse('2026-03-10'))->format('Y-m-d')
        );
    }
}
