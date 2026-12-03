<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\Imunisasi;
use App\Models\User;
use App\Services\ImunisasiScheduleService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImunisasiTerlambatTest extends TestCase
{
    use RefreshDatabase;

    private User $nakes;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-04-15 12:00:00');
        $this->nakes = $this->userWithPermissions('Nakes / Bidan', [
            'imunisasi' => ['can_view', 'can_create', 'can_edit'],
            'balita' => ['can_view'],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_jadwal_menampilkan_penanda_banner_ringkasan_dan_kinerja(): void
    {
        $balita = Balita::factory()->create([
            'name' => 'Balita Terlambat Uji',
            'birth_date' => '2026-01-01',
        ]);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $mulai = microtime(true);

        $response = $this->actingAs($this->nakes)
            ->get(route('balita.jadwal-imunisasi', $balita));

        $durasiMs = (microtime(true) - $mulai) * 1000;
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();

        fwrite(STDOUT, sprintf("Jadwal terlambat: %d query, %.2f ms\n", $jumlahQuery, $durasiMs));
        $response->assertOk()
            ->assertSee('Ada 11 dosis imunisasi yang melewati jadwal dan belum tercatat')
            ->assertSee('Jika dosis sudah diberikan, catat riwayatnya (mis. dari Buku KIA).')
            ->assertSee('Terlambat 3 bulan')
            ->assertSee('tanggal target sudah lewat dan dosis belum tercatat.');
        $response->assertViewHas('jadwal', function (array $jadwal): bool {
            $item = collect($jadwal['item'])->keyBy('kode');

            return $jadwal['ringkasan']['terlambat'] === 11
                && $jadwal['ringkasan']['waktunya'] === 0
                && $jadwal['ringkasan']['daftar_terlambat'][0] === 'Hepatitis B (HB-0)'
                && $item['hb0']['status'] === 'terlambat'
                && $item['bcg']['status'] === 'terlambat'
                && $item['opv1']['status'] === 'terlambat'
                && $item['dpthbhib1']['status'] === 'terlambat'
                && $item['dpthbhib2']['status'] === 'terlambat'
                && $item['dpthbhib3']['status'] === 'belum_waktunya';
        });
        $this->assertLessThanOrEqual(8, $jumlahQuery);
        $this->assertLessThan(2000, $durasiMs);
    }

    public function test_mencatat_dosis_yang_terlambat_menghapus_penanda(): void
    {
        $balita = Balita::factory()->create(['birth_date' => '2026-01-01']);
        $this->actingAs($this->nakes)
            ->post(route('imunisasi.store'), [
                'balita_id' => $balita->id,
                'jenis_vaksin' => 'BCG',
                'tanggal' => '2026-04-15',
            ])
            ->assertRedirect(route('imunisasi.index'));

        $hasil = app(ImunisasiScheduleService::class)->susun($balita, CarbonImmutable::parse('2026-04-15'));
        $bcg = collect($hasil['item'])->firstWhere('kode', 'bcg');

        $this->assertSame('sudah', $bcg['status']);
        $this->assertFalse($bcg['terlambat']);
        $this->assertSame(10, $hasil['ringkasan']['terlambat']);
    }

    public function test_daftar_dan_detail_menampilkan_lencana_hanya_bila_ada_dosis_terlambat(): void
    {
        $balita = Balita::factory()->create([
            'name' => 'Balita Dengan Status',
            'birth_date' => '2026-01-01',
        ]);
        $catatan = Imunisasi::factory()->create([
            'balita_id' => $balita->id,
            'user_id' => $this->nakes->id,
            'jenis_vaksin' => 'BCG',
            'tanggal' => '2026-04-15',
        ]);

        $this->actingAs($this->nakes)
            ->get(route('imunisasi.index'))
            ->assertOk()
            ->assertSee('10 dosis terlambat')
            ->assertSee(route('balita.jadwal-imunisasi', $balita));

        $this->get(route('imunisasi.show', $catatan))
            ->assertOk()
            ->assertSee('Masih ada 10 dosis imunisasi terlambat yang belum tercatat.')
            ->assertSee('Lihat Jadwal');

        $balitaTepatWaktu = Balita::factory()->create([
            'name' => 'Balita Tepat Waktu',
            'birth_date' => '2026-04-15',
        ]);
        Imunisasi::factory()->create([
            'balita_id' => $balitaTepatWaktu->id,
            'user_id' => $this->nakes->id,
            'jenis_vaksin' => 'Hepatitis B (HB-0)',
            'tanggal' => '2026-04-15',
        ]);
        $response = $this->get(route('imunisasi.index', ['search' => 'Tepat Waktu']));
        $response->assertOk()->assertDontSee('dosis terlambat');
    }

    public function test_jumlah_terlambat_batch_setara_dengan_jadwal_dan_maksimal_dua_query(): void
    {
        $balita = collect([
            Balita::factory()->create(['birth_date' => '2026-01-01']),
            Balita::factory()->create(['birth_date' => '2025-10-01']),
            Balita::factory()->create(['birth_date' => '2026-04-01']),
        ]);
        Imunisasi::factory()->create([
            'balita_id' => $balita[0]->id,
            'jenis_vaksin' => 'HB-0',
            'tanggal' => '2026-01-01',
        ]);
        Imunisasi::factory()->create([
            'balita_id' => $balita[1]->id,
            'jenis_vaksin' => 'BCG',
            'tanggal' => '2025-11-01',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $jumlahBatch = app(ImunisasiScheduleService::class)->jumlahTerlambat(
            $balita,
            CarbonImmutable::parse('2026-04-15')
        );
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(2, $jumlahQuery);
        foreach ($balita as $anak) {
            $hasil = app(ImunisasiScheduleService::class)->susun(
                $anak,
                CarbonImmutable::parse('2026-04-15')
            );
            $this->assertSame($hasil['ringkasan']['terlambat'], $jumlahBatch[$anak->id]);
        }
    }

    public function test_guest_dan_warga_tidak_dapat_membuka_jadwal(): void
    {
        $balita = Balita::factory()->create(['birth_date' => '2026-01-01']);
        $url = route('balita.jadwal-imunisasi', $balita);

        $this->get($url)->assertRedirect(route('login'));
        $warga = $this->userWithPermissions('Warga / Orang Tua', [
            'imunisasi' => ['can_view'],
        ]);
        $this->actingAs($warga)->get($url)->assertForbidden();
    }
}
