<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\Imunisasi;
use App\Models\OrangTua;
use App\Models\User;
use App\Services\KartuImunisasiPdfService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class KartuImunisasiPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $nakes;

    private Balita $balita;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-03-10 12:00:00');

        $this->nakes = $this->userWithPermissions('Nakes / Bidan', []);
        $orangTua = OrangTua::factory()->create([
            'nik' => '1234567890123456',
        ]);
        $this->balita = Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'name' => 'Nabila Putri',
            'birth_date' => '2025-03-10',
            'jenis_kelamin' => 'P',
            'qr_code' => 'NC-ABC123DE45',
        ]);
        Imunisasi::factory()->create([
            'balita_id' => $this->balita->id,
            'user_id' => $this->nakes->id,
            'jenis_vaksin' => 'HB-0',
            'tanggal' => '2025-03-10',
            'no_batch' => 'BATCH-123',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_kartu_memuat_identitas_riwayat_jadwal_qr_dan_tidak_menyertakan_nik(): void
    {
        $service = app(KartuImunisasiPdfService::class);
        $data = $service->data($this->balita, $this->nakes);
        $html = $service->html($data);

        $this->assertSame('12 bulan (1 th 0 bln)', $data['identitas']['usia_label']);
        $this->assertSame('10 Mar 2025', $data['identitas']['tanggal_lahir']);
        $this->assertSame('Hepatitis B (HB-0)', $data['riwayat'][0]['vaksin']);
        $this->assertSame('BATCH-123', $data['riwayat'][0]['no_batch']);
        $this->assertSame($this->nakes->name, $data['riwayat'][0]['petugas']);
        $this->assertNotNull($data['qr_data_uri']);
        $this->assertStringContainsString('Nabila Putri', $html);
        $this->assertStringContainsString('Hepatitis B (HB-0)', $html);
        $this->assertStringContainsString('data:image/svg+xml;base64,', $html);
        $this->assertStringNotContainsString('1234567890123456', $html);
        $this->assertStringContainsString('Keputusan pemberian imunisasi ditetapkan oleh tenaga kesehatan.', $html);
    }

    public function test_kartu_pdf_dapat_dilihat_dan_diunduh_dengan_nama_berkas_tanpa_cache(): void
    {
        $url = route('balita.kartu-imunisasi', $this->balita);

        $response = $this->actingAs($this->nakes)
            ->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="kartu-imunisasi-nabila-putri-20260310.pdf"')
            ->assertSee('%PDF-', false);
        $this->assertEqualsCanonicalizing(
            ['private', 'no-store'],
            array_map('trim', explode(',', (string) $response->headers->get('Cache-Control')))
        );

        $this->get($url.'?unduh=1')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="kartu-imunisasi-nabila-putri-20260310.pdf"');
    }

    public function test_kartu_pdf_mengikuti_otorisasi_jadwal_imunisasi(): void
    {
        $url = route('balita.kartu-imunisasi', $this->balita);
        $this->get($url)->assertRedirect(route('login'));

        $warga = $this->userWithPermissions('Warga / Orang Tua', []);
        $this->actingAs($warga)->get($url)->assertForbidden();
    }

    public function test_kartu_tanpa_riwayat_mengingatkan_petugas_untuk_memeriksa_buku_kia(): void
    {
        $balita = Balita::factory()->create([
            'name' => 'Balita Belum Ada Catatan',
        ]);
        $service = app(KartuImunisasiPdfService::class);
        $data = $service->data($balita, $this->nakes);
        $html = $service->html($data);

        $this->assertTrue($data['riwayat_kosong']);
        $this->assertSame([], $data['riwayat']);
        $this->assertStringContainsString('Data belum lengkap', $html);
        $this->assertStringContainsString('mohon catat riwayatnya (mis. dari Buku KIA)', $html);
    }

    public function test_kader_dapat_membuka_pdf_dan_balita_tidak_ditemukan_berstatus_404(): void
    {
        $kader = $this->userWithPermissions('Kader Posyandu', []);
        $this->actingAs($kader)
            ->get(route('balita.kartu-imunisasi', $this->balita))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->nakes)
            ->get('/balita/999999/kartu-imunisasi')
            ->assertNotFound();
    }

    public function test_html_memuat_dosis_terlambat_dan_dua_puluh_dosis_jadwal(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $balita = Balita::factory()->create([
            'name' => 'Balita Terlambat',
            'birth_date' => '2025-03-10',
        ]);

        $service = app(KartuImunisasiPdfService::class);
        $data = $service->data($balita, $this->nakes);
        $html = $service->html($data);

        $this->assertCount(20, collect($data['kelompok_jadwal'])->flatMap(
            fn (array $kelompok): array => $kelompok['item']
        )->all());
        $this->assertStringContainsString('Terlambat', $html);
    }

    public function test_kegagalan_pembuatan_pdf_kembali_ke_jadwal_tanpa_stack_trace(): void
    {
        $this->mock(KartuImunisasiPdfService::class, function ($mock): void {
            $mock->shouldReceive('buat')->once()->andThrow(
                new RuntimeException('kesalahan PDF rahasia')
            );
        });

        $this->actingAs($this->nakes)
            ->get(route('balita.kartu-imunisasi', $this->balita))
            ->assertRedirect(route('balita.jadwal-imunisasi', $this->balita))
            ->assertSessionHas('warning', 'Kartu imunisasi gagal dibuat. Silakan coba lagi.');
    }

    public function test_kinerja_pembuatan_pdf_di_bawah_batas_dan_query_tidak_lebih_dari_sepuluh(): void
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $mulai = hrtime(true);

        $pdf = app(KartuImunisasiPdfService::class)->buat($this->balita, $this->nakes);

        $durasiMs = (hrtime(true) - $mulai) / 1_000_000;
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();
        fwrite(STDOUT, sprintf(
            "\nKinerja kartu: %.2f ms, %d query\n",
            $durasiMs,
            $jumlahQuery
        ));

        $this->assertGreaterThan(0, strlen($pdf->output()));
        $this->assertLessThan(2000, $durasiMs);
        $this->assertLessThanOrEqual(10, $jumlahQuery);
    }
}
