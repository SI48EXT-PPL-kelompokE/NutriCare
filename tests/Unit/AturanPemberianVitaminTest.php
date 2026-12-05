<?php

namespace Tests\Unit;

use App\Services\AturanPemberianVitaminService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AturanPemberianVitaminTest extends TestCase
{
    private AturanPemberianVitaminService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AturanPemberianVitaminService;
    }

    #[DataProvider('tanggalVitaminA')]
    public function test_bulan_pemberian_vitamin_a(string $tanggal, string $lahir, bool $sesuai): void
    {
        $kesalahan = $this->service->periksa(
            'Vitamin A',
            CarbonImmutable::parse($tanggal),
            CarbonImmutable::parse($lahir),
            'Dosis bebas'
        );

        if ($sesuai) {
            $this->assertArrayNotHasKey('date', $kesalahan);

            return;
        }

        $this->assertStringContainsString('hanya dapat dicatat', $kesalahan['date']);
    }

    public static function tanggalVitaminA(): array
    {
        return [
            '31 Januari ditolak' => ['2026-01-31', '2025-05-31', false],
            '1 Februari lolos' => ['2026-02-01', '2025-06-01', true],
            '28 Februari lolos' => ['2026-02-28', '2025-06-28', true],
            '29 Februari tahun kabisat lolos' => ['2024-02-29', '2023-06-29', true],
            '1 Maret ditolak' => ['2026-03-01', '2025-07-01', false],
            '31 Juli ditolak' => ['2026-07-31', '2025-11-30', false],
            '1 Agustus lolos' => ['2026-08-01', '2025-12-01', true],
            '31 Agustus lolos' => ['2026-08-31', '2025-12-31', true],
            '1 September ditolak' => ['2026-09-01', '2026-01-01', false],
        ];
    }

    #[DataProvider('batasUsiaVitaminA')]
    public function test_batas_usia_vitamin_a(string $tanggal, string $lahir, bool $sesuai, ?int $usia): void
    {
        $kesalahan = $this->service->periksa(
            'Vitamin A',
            CarbonImmutable::parse($tanggal),
            CarbonImmutable::parse($lahir),
            'Dosis bebas'
        );

        if ($sesuai) {
            $this->assertArrayNotHasKey('date', $kesalahan);

            return;
        }

        $this->assertStringContainsString("Usia balita pada tanggal pemberian: {$usia} bulan.", $kesalahan['date']);
    }

    public static function batasUsiaVitaminA(): array
    {
        return [
            '5 bulan 29 hari ditolak' => ['2026-02-28', '2025-09-30', false, 5],
            'tepat 6 bulan dengan lahir akhir bulan lolos' => ['2026-02-28', '2025-08-31', true, 6],
            '59 bulan dengan lahir akhir bulan lolos' => ['2026-02-28', '2021-03-31', true, 59],
            '60 bulan ditolak' => ['2026-02-28', '2021-02-28', false, 60],
            '6 bulan dari tanggal lahir kabisat lolos' => ['2024-08-29', '2024-02-29', true, 6],
        ];
    }

    #[DataProvider('kecocokanKapsul')]
    public function test_kecocokan_kapsul_dibandingkan_dengan_usia(
        string $dosis,
        string $tanggal,
        string $lahir,
        bool $sesuai
    ): void {
        $kesalahan = $this->service->periksa(
            'Vitamin A',
            CarbonImmutable::parse($tanggal),
            CarbonImmutable::parse($lahir),
            $dosis
        );

        if ($sesuai) {
            $this->assertArrayNotHasKey('dosis', $kesalahan);

            return;
        }

        $this->assertArrayHasKey('dosis', $kesalahan);
    }

    public static function kecocokanKapsul(): array
    {
        return [
            'kapsul biru usia 6 bulan' => ['100.000 IU (kapsul biru)', '2026-02-28', '2025-08-31', true],
            'kapsul biru usia 11 bulan' => ['100.000 IU (kapsul biru)', '2026-02-28', '2025-03-31', true],
            'kapsul biru usia 12 bulan ditolak' => ['100.000 IU (kapsul biru)', '2026-02-28', '2025-02-28', false],
            'kapsul merah usia 11 bulan ditolak' => ['200.000 IU (kapsul merah)', '2026-02-28', '2025-03-31', false],
            'kapsul merah usia 12 bulan' => ['200.000 IU (kapsul merah)', '2026-02-28', '2025-02-28', true],
            'kapsul merah usia 59 bulan' => ['200.000 IU (kapsul merah)', '2026-02-28', '2021-03-31', true],
            'normalisasi huruf dan spasi' => ['  100.000 IU   (KAPSUL BIRU)  ', '2026-02-28', '2025-08-31', true],
            'dosis bebas tidak diperiksa' => ['1 kapsul', '2026-02-28', '2025-02-28', true],
        ];
    }

    public function test_jenis_tanpa_aturan_lolos_tanpa_memeriksa_tanggal_atau_usia(): void
    {
        foreach (['Tablet Fe', 'Obat Cacing'] as $jenis) {
            $this->assertSame([], $this->service->periksa(
                $jenis,
                CarbonImmutable::parse('2030-03-01'),
                CarbonImmutable::parse('2029-01-01'),
                'Dosis bebas'
            ));
        }
    }

    public function test_pesan_menyebut_bulan_usia_dan_keterangan_kapsul(): void
    {
        $bulan = $this->service->periksa(
            'Vitamin A',
            CarbonImmutable::parse('2026-03-01'),
            CarbonImmutable::parse('2025-07-01'),
            'Dosis bebas'
        );
        $usia = $this->service->periksa(
            'Vitamin A',
            CarbonImmutable::parse('2026-02-01'),
            CarbonImmutable::parse('2025-10-01'),
            'Dosis bebas'
        );
        $kapsul = $this->service->periksa(
            'Vitamin A',
            CarbonImmutable::parse('2026-02-01'),
            CarbonImmutable::parse('2025-06-01'),
            '200.000 IU (kapsul merah)'
        );

        $this->assertStringContainsString('Maret 2026', $bulan['date']);
        $this->assertStringContainsString('Usia balita pada tanggal pemberian: 4 bulan.', $usia['date']);
        $this->assertSame(
            'Kapsul merah (200.000 IU) untuk anak usia 12 sampai 59 bulan. Usia balita pada tanggal pemberian: 8 bulan.',
            $kapsul['dosis']
        );
    }

    public function test_ringkasan_aturan_berasal_dari_konfigurasi(): void
    {
        $this->assertSame(
            'Vitamin A: hanya Februari dan Agustus, balita usia 6 sampai 59 bulan',
            $this->service->ringkasanAturan('Vitamin A')
        );
        $this->assertNull($this->service->ringkasanAturan('Tablet Fe'));
    }
}
