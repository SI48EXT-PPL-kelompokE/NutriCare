<?php

namespace Tests\Unit;

use App\Services\ImunisasiScheduleService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AturanTerlambatTest extends TestCase
{
    #[DataProvider('statusDenganToleransiNol')]
    public function test_toleransi_nol_menggunakan_perbandingan_tanggal(
        string $hariIni,
        string $status,
        ?int $hariTerlambat
    ): void {
        $hasil = ImunisasiScheduleService::statusDosis(
            CarbonImmutable::parse('2026-03-10 00:00:00'),
            CarbonImmutable::parse($hariIni),
            0,
            true
        );

        $this->assertSame($status, $hasil['status']);
        $this->assertSame($hariTerlambat, $hasil['hari_terlambat']);
    }

    public static function statusDenganToleransiNol(): array
    {
        return [
            'sehari sebelum target' => ['2026-03-09', 'belum_waktunya', null],
            'tepat di tanggal target' => ['2026-03-10 23:59:59', 'waktunya', null],
            'sehari sesudah target' => ['2026-03-11', 'terlambat', 1],
        ];
    }

    #[DataProvider('statusDenganToleransiTigaPuluhHari')]
    public function test_toleransi_tiga_puluh_hari_menerima_hari_terakhir(
        string $hariIni,
        string $status,
        ?int $hariTerlambat
    ): void {
        $hasil = ImunisasiScheduleService::statusDosis(
            CarbonImmutable::parse('2026-03-10'),
            CarbonImmutable::parse($hariIni),
            30,
            true
        );

        $this->assertSame($status, $hasil['status']);
        $this->assertSame($hariTerlambat, $hasil['hari_terlambat']);
    }

    public static function statusDenganToleransiTigaPuluhHari(): array
    {
        return [
            'hari ke-30' => ['2026-04-09', 'waktunya', null],
            'hari ke-31' => ['2026-04-10', 'terlambat', 1],
        ];
    }

    #[DataProvider('tanggalPemberian')]
    public function test_dosis_yang_sudah_diberikan_tidak_pernah_terlambat(string $tanggalDiberikan): void
    {
        $hasil = ImunisasiScheduleService::statusDosis(
            CarbonImmutable::parse('2026-03-10'),
            CarbonImmutable::parse('2026-06-01'),
            0,
            true,
            CarbonImmutable::parse($tanggalDiberikan)
        );

        $this->assertSame('sudah', $hasil['status']);
        $this->assertFalse($hasil['terlambat']);
        $this->assertNull($hasil['hari_terlambat']);
    }

    public static function tanggalPemberian(): array
    {
        return [
            'sebelum target' => ['2026-03-09'],
            'tepat pada target' => ['2026-03-10'],
            'sesudah target' => ['2026-03-11'],
        ];
    }

    public function test_dosis_yang_tidak_ditandai_tetap_waktunya_setelah_tenggat(): void
    {
        $hasil = ImunisasiScheduleService::statusDosis(
            CarbonImmutable::parse('2026-03-10'),
            CarbonImmutable::parse('2026-04-10'),
            0,
            false
        );

        $this->assertSame('waktunya', $hasil['status']);
        $this->assertFalse($hasil['terlambat']);
    }

    #[DataProvider('labelHariTerlambat')]
    public function test_label_terlambat_menggunakan_hari_lalu_bulan(
        int $hari,
        string $label
    ): void {
        $this->assertSame($label, ImunisasiScheduleService::labelTerlambat($hari));
    }

    public static function labelHariTerlambat(): array
    {
        return [
            '12 hari' => [12, 'Terlambat 12 hari'],
            '29 hari' => [29, 'Terlambat 29 hari'],
            '30 hari' => [30, 'Terlambat 1 bulan'],
            '65 hari' => [65, 'Terlambat 2 bulan'],
        ];
    }

    #[DataProvider('targetAkhirBulan')]
    public function test_target_satu_bulan_mengikuti_akhir_bulan(
        string $tanggalLahir,
        string $tanggalTarget
    ): void {
        $lahir = CarbonImmutable::parse($tanggalLahir);

        $target = ImunisasiScheduleService::tanggalTarget(
            $lahir,
            $lahir,
            ['tenggat' => ['bulan' => 1]]
        );

        $this->assertSame($tanggalTarget, $target->format('Y-m-d'));
    }

    public static function targetAkhirBulan(): array
    {
        return [
            'Februari bukan kabisat' => ['2026-01-31', '2026-02-28'],
            'Februari tahun kabisat' => ['2024-01-31', '2024-02-29'],
        ];
    }
}
