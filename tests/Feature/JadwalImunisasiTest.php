<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\Imunisasi;
use App\Models\Role;
use App\Models\User;
use App\Services\ImunisasiScheduleService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class JadwalImunisasiTest extends TestCase
{
    use RefreshDatabase;

    private User $nakes;
    private User $kader;
    private Balita $balita;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-03-10 12:00:00');

        $this->nakes = $this->userWithPermissions('Nakes / Bidan', [
            'imunisasi' => ['can_view', 'can_create', 'can_edit'],
            'balita' => ['can_view'],
        ]);
        $this->kader = $this->userWithPermissions('Kader Posyandu', [
            'imunisasi' => ['can_view', 'can_create'],
            'balita' => ['can_view'],
        ]);
        $this->balita = Balita::factory()->create([
            'birth_date' => '2026-01-10',
            'name' => 'Balita Jadwal Uji',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_nakes_dan_kader_dapat_membuka_jadwal_guest_diarahkan_warga_ditolak(): void
    {
        $url = route('balita.jadwal-imunisasi', $this->balita);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->nakes)->get($url)->assertOk();
        $this->actingAs($this->kader)->get($url)->assertOk();

        $warga = $this->userWithPermissions('Warga / Orang Tua', [
            'imunisasi' => ['can_view'],
        ]);
        $this->actingAs($warga)->get($url)->assertForbidden();
    }

    public function test_admin_hanya_dapat_membuka_jadwal_jika_memiliki_permission_imunisasi_view(): void
    {
        $adminTanpaAkses = $this->userWithPermissions(Role::ADMIN, []);
        $this->actingAs($adminTanpaAkses)
            ->get(route('balita.jadwal-imunisasi', $this->balita))
            ->assertForbidden();

        $adminDenganAkses = $this->userWithPermissions(Role::ADMIN, [
            'imunisasi' => ['can_view'],
        ]);
        $this->actingAs($adminDenganAkses)
            ->get(route('balita.jadwal-imunisasi', $this->balita))
            ->assertOk();
    }

    public function test_halaman_memuat_dua_puluh_item_dan_menampilkan_penanda_terlambat(): void
    {
        $response = $this->actingAs($this->nakes)
            ->get(route('balita.jadwal-imunisasi', $this->balita));

        $response->assertOk()
            ->assertViewIs('imunisasi.jadwal')
            ->assertSee('Terlambat')
            ->assertSee('Ada 3 dosis imunisasi yang melewati jadwal dan belum tercatat')
            ->assertSee('Hepatitis B (HB-0)', false);
        $response->assertViewHas('jadwal', fn (array $jadwal): bool => count($jadwal['item']) === 20);
        $response->assertSee('Keputusan pemberian imunisasi ditetapkan oleh tenaga kesehatan.');
    }

    public function test_link_catat_mengisi_balita_dan_kode_vaksin_yang_valid_dan_mengabaikan_kode_tidak_valid(): void
    {
        $this->actingAs($this->nakes)
            ->get(route('balita.jadwal-imunisasi', $this->balita))
            ->assertSee(route('imunisasi.create', [
                'balita_id' => $this->balita->id,
                'jenis_vaksin' => 'opv1',
            ]));

        $this->get(route('imunisasi.create', [
            'balita_id' => $this->balita->id,
            'jenis_vaksin' => 'opv1',
        ]))->assertOk()->assertSee('Polio Tetes 1 (OPV 1)');

        $this->get(route('imunisasi.create', [
            'balita_id' => $this->balita->id,
            'jenis_vaksin' => 'tidak-valid',
        ]))->assertOk()->assertDontSee('value="tidak-valid"', false);
    }

    public function test_form_menyimpan_label_baru_menolak_label_tidak_valid_dan_edit_menjaga_label_legacy(): void
    {
        $this->actingAs($this->nakes)->post(route('imunisasi.store'), [
            'balita_id' => $this->balita->id,
            'jenis_vaksin' => 'Polio Tetes 1 (OPV 1)',
            'tanggal' => '2026-01-10',
        ])->assertRedirect(route('imunisasi.index'));

        $this->assertDatabaseHas('imunisasi', [
            'balita_id' => $this->balita->id,
            'jenis_vaksin' => 'Polio Tetes 1 (OPV 1)',
        ]);

        $this->post(route('imunisasi.store'), [
            'balita_id' => $this->balita->id,
            'jenis_vaksin' => 'Bukan Vaksin',
            'tanggal' => '2026-01-10',
        ])->assertSessionHasErrors('jenis_vaksin');

        $legacy = Imunisasi::factory()->create([
            'balita_id' => $this->balita->id,
            'user_id' => $this->nakes->id,
            'jenis_vaksin' => 'Rotavirus',
            'tanggal' => '2026-02-10',
        ]);
        $this->get(route('imunisasi.edit', $legacy))
            ->assertOk()
            ->assertSee('Rotavirus (label catatan lama)');

        $this->put(route('imunisasi.update', $legacy), [
            'balita_id' => $this->balita->id,
            'jenis_vaksin' => 'Rotavirus',
            'tanggal' => '2026-02-10',
        ])->assertRedirect(route('imunisasi.index'));

        $this->assertDatabaseHas('imunisasi', [
            'id' => $legacy->id,
            'jenis_vaksin' => 'Rotavirus',
        ]);
    }

    public function test_catatan_imunisasi_yang_disimpan_mengubah_item_menjadi_selesai(): void
    {
        $this->actingAs($this->nakes)->post(route('imunisasi.store'), [
            'balita_id' => $this->balita->id,
            'jenis_vaksin' => 'Hepatitis B (HB-0)',
            'tanggal' => '2026-01-10',
        ]);

        $hasil = app(ImunisasiScheduleService::class)->susun(
            $this->balita,
            CarbonImmutable::parse('2026-01-10')
        );
        $hb0 = collect($hasil['item'])->firstWhere('kode', 'hb0');

        $this->assertSame('sudah', $hb0['status']);
        $this->assertFalse($hb0['terlambat']);
        $this->assertSame('2026-01-10', $hb0['diberikan']['tanggal']);
        $this->assertSame($this->nakes->name, $hb0['diberikan']['petugas']);
    }

    public function test_status_tenggat_alias_legacy_duplikat_dan_catatan_tidak_cocok(): void
    {
        Imunisasi::factory()->create([
            'balita_id' => $this->balita->id,
            'jenis_vaksin' => 'HB-0',
            'tanggal' => '2026-01-10',
        ]);
        Imunisasi::factory()->create([
            'balita_id' => $this->balita->id,
            'jenis_vaksin' => 'HB-0',
            'tanggal' => '2026-01-12',
        ]);
        Imunisasi::factory()->create([
            'balita_id' => $this->balita->id,
            'jenis_vaksin' => 'Rotavirus',
            'tanggal' => '2026-02-10',
        ]);

        $hasil = app(ImunisasiScheduleService::class)->untukBalita(
            $this->balita,
            CarbonImmutable::parse('2026-03-10')
        );
        $items = collect($hasil['item'])->keyBy('kode');

        $this->assertSame('sudah', $items['hb0']['status']);
        $this->assertSame('2026-01-10', $items['hb0']['diberikan']['tanggal']);
        $this->assertSame('waktunya', $items['dpthbhib1']['status']);
        $this->assertSame('terlambat', $items['bcg']['status']);
        $this->assertSame('Menunggu dosis sebelumnya', $items['opv2']['catatan']);
        $this->assertCount(1, $hasil['peringatan']);
        $this->assertCount(1, $hasil['di_luar_jadwal']);
        $this->assertSame('DPT-HB-Hib 1', $hasil['berikutnya']['label']);
        $this->assertSame(1, $hasil['ringkasan']['selesai']);
        $this->assertSame(4, $hasil['ringkasan']['waktunya']);
        $this->assertSame(2, $hasil['ringkasan']['belum_diberikan']);
    }

    public function test_batas_status_tepat_di_tanggal_mulai_tenggat_dan_sehari_setelahnya(): void
    {
        foreach ([
            ['today' => '2026-03-10', 'expected' => 'waktunya'],
            ['today' => '2026-04-09', 'expected' => 'terlambat'],
            ['today' => '2026-04-10', 'expected' => 'terlambat'],
        ] as $case) {
            $hasil = app(ImunisasiScheduleService::class)->untukBalita(
                $this->balita,
                CarbonImmutable::parse($case['today'])
            );
            $item = collect($hasil['item'])->firstWhere('kode', 'dpthbhib1');
            $this->assertSame($case['expected'], $item['status']);
        }
    }

    public function test_balita_tanpa_catatan_dan_lebih_dari_delapan_belas_bulan_memiliki_ringkasan_konsisten(): void
    {
        $tanpaCatatan = app(ImunisasiScheduleService::class)->untukBalita(
            $this->balita,
            CarbonImmutable::parse('2026-01-10')
        );
        $this->assertSame(20, $tanpaCatatan['ringkasan']['total']);
        $this->assertSame(0, $tanpaCatatan['ringkasan']['selesai']);
        $this->assertNotNull($tanpaCatatan['berikutnya']);

        $balitaLebihBesar = Balita::factory()->create(['birth_date' => '2024-01-10']);
        $lewatJadwal = app(ImunisasiScheduleService::class)->untukBalita(
            $balitaLebihBesar,
            CarbonImmutable::parse('2026-01-10')
        );
        $this->assertSame(20, $lewatJadwal['ringkasan']['belum_diberikan']);
        $this->assertSame('terlambat', $lewatJadwal['berikutnya']['status']);
    }

    public function test_command_penyelarasan_aman_saat_dry_run_dan_mengabaikan_label_ambigu(): void
    {
        $jelas = Imunisasi::factory()->create([
            'balita_id' => $this->balita->id,
            'jenis_vaksin' => 'HB-0',
        ]);
        $ambigu = Imunisasi::factory()->create([
            'balita_id' => $this->balita->id,
            'jenis_vaksin' => 'PCV',
        ]);

        Artisan::call('imunisasi:selaraskan-label');
        $this->assertSame('HB-0', $jelas->fresh()->jenis_vaksin);

        Artisan::call('imunisasi:selaraskan-label', ['--apply' => true]);
        $this->assertSame('Hepatitis B (HB-0)', $jelas->fresh()->jenis_vaksin);
        $this->assertSame('PCV', $ambigu->fresh()->jenis_vaksin);
    }

    public function test_jadwal_tidak_mengalami_n_plus_satu_dan_respons_di_bawah_dua_detik(): void
    {
        $jumlahQuery = 0;
        DB::listen(function () use (&$jumlahQuery): void {
            $jumlahQuery++;
        });

        $mulai = microtime(true);
        $this->actingAs($this->nakes)
            ->get(route('balita.jadwal-imunisasi', $this->balita))
            ->assertOk();
        $durasiMs = (microtime(true) - $mulai) * 1000;

        fwrite(STDOUT, sprintf("Jadwal imunisasi: %d query, %.2f ms\n", $jumlahQuery, $durasiMs));
        $this->assertLessThanOrEqual(8, $jumlahQuery, "Jumlah query: {$jumlahQuery}");
        $this->assertLessThan(2000, $durasiMs, "Waktu respons: {$durasiMs} ms");
    }
}
