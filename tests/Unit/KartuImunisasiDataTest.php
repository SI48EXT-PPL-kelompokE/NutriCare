<?php

namespace Tests\Unit;

use App\Models\Balita;
use App\Models\Imunisasi;
use App\Models\OrangTua;
use App\Models\User;
use App\Services\ImunisasiScheduleService;
use App\Services\KartuImunisasiPdfService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KartuImunisasiDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_nama_berkas_memakai_slug_aman_tanggal_dan_panjang_maksimal(): void
    {
        $service = app(KartuImunisasiPdfService::class);
        $balita = Balita::factory()->make(['name' => "Ayu's Balita"]);
        $tanggal = CarbonImmutable::parse('2026-08-10');

        $this->assertSame(
            'kartu-imunisasi-ayus-balita-20260810.pdf',
            $service->namaBerkas($balita, $tanggal)
        );

        $balita->name = str_repeat('NamaBalita', 20);
        $nama = $service->namaBerkas($balita, $tanggal);
        $this->assertLessThanOrEqual(112, strlen($nama));
        $this->assertMatchesRegularExpression('/^kartu-imunisasi-[a-z0-9-]+-[0-9]{8}\.pdf$/', $nama);

        $balita->name = '';
        $this->assertSame(
            'kartu-imunisasi-balita-20260810.pdf',
            $service->namaBerkas($balita, $tanggal)
        );
    }

    public function test_data_memuat_riwayat_urut_dua_puluh_dosis_ringkasan_dan_tanpa_nik(): void
    {
        CarbonImmutable::setTestNow('2026-08-10 12:00:00');
        $orangTua = OrangTua::factory()->create(['nik' => '1234567890123456']);
        $balita = Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'name' => 'Bayi Lengkap',
            'birth_date' => '2025-08-10',
        ]);
        $pencetak = $this->userWithPermissions('Nakes / Bidan', []);
        $pencetak->update(['name' => 'Bidan Penguji']);

        Imunisasi::factory()->create([
            'balita_id' => $balita->id,
            'user_id' => $pencetak->id,
            'jenis_vaksin' => 'Hepatitis B (HB-0)',
            'tanggal' => '2025-08-12',
        ]);
        Imunisasi::factory()->create([
            'balita_id' => $balita->id,
            'user_id' => $pencetak->id,
            'jenis_vaksin' => 'BCG',
            'tanggal' => '2025-08-11',
        ]);

        $service = app(KartuImunisasiPdfService::class);
        $data = $service->data($balita, $pencetak, CarbonImmutable::now());
        $jadwal = app(ImunisasiScheduleService::class)->susun($balita, CarbonImmutable::now());

        $this->assertFalse($data['riwayat_kosong']);
        $this->assertSame(['2025-08-11', '2025-08-12'], array_column($data['riwayat'], 'tanggal'));
        $this->assertCount(20, $data['kelompok_jadwal'] === []
            ? []
            : collect($data['kelompok_jadwal'])->flatMap(fn (array $kelompok): array => $kelompok['item'])->all());
        $this->assertSame($jadwal['ringkasan'], $data['ringkasan']);
        $this->assertCount(20, ImunisasiScheduleService::jadwal());
        $this->assertArrayNotHasKey('nik', $data['identitas']);
        $this->assertStringNotContainsString('1234567890123456', json_encode($data, JSON_UNESCAPED_UNICODE));

        CarbonImmutable::setTestNow();
    }

    public function test_riwayat_kosong_hanya_benar_bila_tidak_ada_catatan(): void
    {
        $balitaKosong = Balita::factory()->create();
        $balitaIsi = Balita::factory()->create();
        $pencetak = $this->userWithPermissions('Nakes / Bidan', []);
        Imunisasi::factory()->create([
            'balita_id' => $balitaIsi->id,
            'user_id' => $pencetak->id,
            'jenis_vaksin' => 'BCG',
            'tanggal' => '2026-01-10',
        ]);

        $service = app(KartuImunisasiPdfService::class);

        $this->assertTrue($service->data($balitaKosong, $pencetak)['riwayat_kosong']);
        $this->assertFalse($service->data($balitaIsi, $pencetak)['riwayat_kosong']);
    }
}
