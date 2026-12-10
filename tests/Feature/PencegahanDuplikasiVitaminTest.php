<?php

namespace Tests\Feature;

use App\Exceptions\DuplikatPemberianException;
use App\Models\Balita;
use App\Models\OrangTua;
use App\Models\PemberianVitamin;
use App\Models\Role;
use App\Models\User;
use App\Services\PemberianVitaminService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PencegahanDuplikasiVitaminTest extends TestCase
{
    use RefreshDatabase;

    private User $nakes;

    private Balita $balita;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2028-12-15 10:00:00');

        $role = Role::firstOrCreate(['name_role' => 'Nakes / Bidan']);
        $role->permissions()->updateOrCreate(
            ['module_name' => 'vitamin'],
            [
                'name' => 'Vitamin',
                'can_view' => true,
                'can_create' => true,
                'can_edit' => true,
                'can_delete' => true,
            ]
        );
        $this->nakes = User::factory()->create([
            'role_id' => $role->id,
            'name' => 'Bidan Uji',
        ]);
        $this->balita = $this->buatBalita('2027-06-01', 'Balita Uji Duplikasi');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_store_menolak_duplikat_dan_menampilkan_catatan_petugas_serta_kartu_info(): void
    {
        $this->actingAs($this->nakes)
            ->post(route('vitamin.store'), $this->data([
                'date' => '2028-02-10',
            ]))
            ->assertRedirect();
        $catatanPertama = PemberianVitamin::query()->firstOrFail();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $mulai = hrtime(true);
        $response = $this->actingAs($this->nakes)
            ->from(route('vitamin.create'))
            ->post(route('vitamin.store'), $this->data([
                'date' => '2028-02-20',
                'dosis' => 'Dosis percobaan',
            ]));
        $durasiMs = (hrtime(true) - $mulai) / 1_000_000;
        $queryPemeriksaanDuplikat = collect(DB::getQueryLog())
            ->filter(function (array $query): bool {
                $sql = strtolower(ltrim($query['query']));

                if (! str_starts_with($sql, 'select')) {
                    return false;
                }

                return str_contains($sql, 'pemberian_vitamin')
                    || (str_contains($sql, 'from `users`') && str_contains($sql, '`id` in'));
            })
            ->count();
        DB::disableQueryLog();

        $response->assertRedirect(route('vitamin.create'))
            ->assertSessionHasErrors('jenis_vit')
            ->assertSessionHasErrors([
                'jenis_vit' => "Balita ini sudah memiliki catatan Vitamin A pada Feb 2028 (tanggal 10 Feb 2028, dicatat oleh Bidan Uji). Satu jenis hanya dapat dicatat satu kali dalam satu periode.",
            ]);

        $this->get(route('vitamin.create'))
            ->assertOk()
            ->assertSee('Balita ini sudah memiliki catatan Vitamin A pada Feb 2028')
            ->assertSee('tanggal 10 Feb 2028, dicatat oleh Bidan Uji')
            ->assertSee('Satu jenis hanya dapat dicatat satu kali dalam satu periode.')
            ->assertSee('Catatan yang sudah ada')
            ->assertSee('100.000 IU (kapsul biru)')
            ->assertSee('Lihat catatan')
            ->assertSee('Ubah catatan itu')
            ->assertSee(route('vitamin.show', $catatanPertama->id))
            ->assertSee(route('vitamin.edit', $catatanPertama->id))
            ->assertSee('2028-02-20', false)
            ->assertSee('Dosis percobaan');

        $this->assertDatabaseCount('pemberian_vitamin', 1);
        $this->assertLessThanOrEqual(2, $queryPemeriksaanDuplikat);
        $this->assertLessThan(2000, $durasiMs);
        fwrite(STDOUT, sprintf(
            "\nKinerja pemeriksaan duplikasi: %.2f ms, %d query duplikasi\n",
            $durasiMs,
            $queryPemeriksaanDuplikat
        ));
    }

    public function test_mengizinkan_jenis_beda_bulan_beda_atau_balita_beda(): void
    {
        $this->catatan('Vitamin A', '2028-02-10');
        $balitaLain = $this->buatBalita('2027-06-01', 'Balita Kedua');

        $this->actingAs($this->nakes)->post(route('vitamin.store'), $this->data([
            'jenis_vit' => 'Tablet Fe',
            'date' => '2028-02-20',
            'dosis' => 'Sesuai arahan',
        ]))->assertRedirect();

        $this->post(route('vitamin.store'), $this->data([
            'date' => '2028-08-10',
            'dosis' => '200.000 IU (kapsul merah)',
        ]))->assertRedirect();

        $this->post(route('vitamin.store'), $this->data([
            'balita_id' => $balitaLain->id,
            'date' => '2028-02-20',
        ]))->assertRedirect();

        $this->assertDatabaseCount('pemberian_vitamin', 4);
    }

    public function test_batas_periode_bulan_kalender_dan_tahun_kabisat(): void
    {
        $this->catatan('Tablet Fe', '2028-01-31');
        $this->actingAs($this->nakes)->post(route('vitamin.store'), $this->data([
            'jenis_vit' => 'Tablet Fe',
            'date' => '2028-02-01',
            'dosis' => 'Sesuai arahan',
        ]))->assertRedirect();

        $this->post(route('vitamin.store'), $this->data([
            'jenis_vit' => 'Tablet Fe',
            'date' => '2028-02-28',
            'dosis' => 'Sesuai arahan',
        ]))->assertSessionHasErrors('jenis_vit');

        $balitaLain = $this->buatBalita('2027-06-01', 'Balita Kabisat');
        $this->post(route('vitamin.store'), $this->data([
            'balita_id' => $balitaLain->id,
            'jenis_vit' => 'Obat Cacing',
            'date' => '2028-02-29',
            'dosis' => 'Sesuai arahan',
        ]))->assertRedirect();
        $this->post(route('vitamin.store'), $this->data([
            'balita_id' => $balitaLain->id,
            'jenis_vit' => 'Obat Cacing',
            'date' => '2028-02-01',
            'dosis' => 'Sesuai arahan',
        ]))->assertSessionHasErrors('jenis_vit');

        $this->assertDatabaseHas('pemberian_vitamin', [
            'balita_id' => $balitaLain->id,
            'jenis_vit' => 'Obat Cacing',
            'date' => '2028-02-29',
            'periode' => '2028-02',
        ]);
        $this->assertDatabaseCount('pemberian_vitamin', 3);
    }

    public function test_mendeteksi_duplikat_tanggal_meski_periode_catatan_lama_tidak_konsisten(): void
    {
        $existing = $this->catatan('Tablet Fe', '2028-02-10');
        DB::table('pemberian_vitamin')
            ->where('id', $existing->id)
            ->update(['periode' => '2028-03']);

        $this->actingAs($this->nakes)
            ->from(route('vitamin.create'))
            ->post(route('vitamin.store'), $this->data([
                'jenis_vit' => 'Tablet Fe',
                'date' => '2028-02-20',
                'dosis' => 'Sesuai arahan',
            ]))
            ->assertRedirect(route('vitamin.create'))
            ->assertSessionHasErrors('jenis_vit');

        $this->assertDatabaseCount('pemberian_vitamin', 1);
    }

    public function test_update_mengecualikan_dirinya_menolak_benturan_dan_menghitung_periode_baru(): void
    {
        $pertama = $this->catatan('Tablet Fe', '2028-02-01');
        $kedua = $this->catatan('Tablet Fe', '2028-03-01');

        $this->actingAs($this->nakes)->put(route('vitamin.update', $pertama), $this->data([
            'jenis_vit' => 'Tablet Fe',
            'date' => '2028-02-01',
            'dosis' => 'Dosis diperbarui',
        ]))->assertRedirect(route('vitamin.show', $pertama));

        $this->put(route('vitamin.update', $kedua), $this->data([
            'jenis_vit' => 'Tablet Fe',
            'date' => '2028-02-20',
            'dosis' => 'Tidak boleh tersimpan',
        ]))->assertSessionHasErrors('jenis_vit');
        $this->assertDatabaseHas('pemberian_vitamin', [
            'id' => $kedua->id,
            'date' => '2028-03-01',
            'periode' => '2028-03',
            'dosis' => '100.000 IU (kapsul biru)',
        ]);

        $this->put(route('vitamin.update', $kedua), $this->data([
            'jenis_vit' => 'Tablet Fe',
            'date' => '2028-04-01',
            'dosis' => 'Dosis bulan baru',
        ]))->assertRedirect(route('vitamin.show', $kedua));
        $this->assertDatabaseHas('pemberian_vitamin', [
            'id' => $kedua->id,
            'date' => '2028-04-01',
            'periode' => '2028-04',
        ]);
    }

    public function test_kegagalan_interval_kf22_tidak_menampilkan_pesan_duplikat(): void
    {
        $this->catatan('Vitamin A', '2028-02-10');
        $response = $this->actingAs($this->nakes)
            ->from(route('vitamin.create'))
            ->post(route('vitamin.store'), $this->data([
                'date' => '2028-03-10',
            ]));

        $response->assertRedirect(route('vitamin.create'))
            ->assertSessionHasErrors('date')
            ->assertSessionDoesntHaveErrors('jenis_vit');
        $errors = $response->getSession()->get('errors')->getBag('default');
        $this->assertFalse($errors->has('jenis_vit'));
        $this->assertDatabaseCount('pemberian_vitamin', 1);
    }

    public function test_service_langsung_melempar_exception_domain_dengan_catatan_bentrok(): void
    {
        $existing = $this->catatan('Tablet Fe', '2028-02-10');

        try {
            app(PemberianVitaminService::class)->simpan([
                'balita_id' => $this->balita->id,
                'jenis_vit' => 'Tablet Fe',
                'date' => '2028-02-20',
                'dosis' => 'Sesuai arahan',
            ], $this->nakes->id);
            $this->fail('Duplikat seharusnya dilempar sebagai exception domain.');
        } catch (DuplikatPemberianException $exception) {
            $this->assertSame($existing->id, $exception->catatanBentrok->id);
            $this->assertStringContainsString('tanggal 10 Feb 2028', $exception->getMessage());
        }

        $this->assertDatabaseCount('pemberian_vitamin', 1);
    }

    public function test_jaring_pengaman_database_dikembalikan_sebagai_error_validasi_dengan_kartu(): void
    {
        $injeksiAktif = true;
        PemberianVitamin::creating(function (PemberianVitamin $pemberian) use (&$injeksiAktif): void {
            if (! $injeksiAktif) {
                return;
            }
            $injeksiAktif = false;
            $tanggal = $pemberian->date->format('Y-m-d');

            DB::table('pemberian_vitamin')->insert([
                'balita_id' => $pemberian->balita_id,
                'user_id' => $pemberian->user_id,
                'jenis_vit' => $pemberian->jenis_vit,
                'dosis' => 'Sudah masuk bersamaan',
                'date' => $tanggal,
                'periode' => PemberianVitamin::periodeDariTanggal($tanggal),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $response = $this->actingAs($this->nakes)
            ->from(route('vitamin.create'))
            ->post(route('vitamin.store'), $this->data([
                'jenis_vit' => 'Tablet Fe',
                'date' => '2028-02-10',
                'dosis' => 'Sesuai arahan',
            ]));

        $response->assertRedirect(route('vitamin.create'))
            ->assertSessionHasErrors('jenis_vit')
            ->assertSessionHas('pemberianVitaminDuplikat');
        $this->get(route('vitamin.create'))
            ->assertOk()
            ->assertSee('Catatan yang sudah ada')
            ->assertSee('Sudah masuk bersamaan')
            ->assertSee(route('vitamin.edit', PemberianVitamin::query()->value('id')));
        $this->assertDatabaseCount('pemberian_vitamin', 1);
    }

    public function test_audit_melaporkan_duplikat_tanggal_dan_periode_tidak_konsisten_tanpa_mengubah_data(): void
    {
        $waktu = now();
        DB::table('pemberian_vitamin')->insert([
            [
                'balita_id' => $this->balita->id,
                'user_id' => $this->nakes->id,
                'jenis_vit' => 'Tablet Fe',
                'dosis' => 'Sesuai arahan',
                'date' => '2028-02-05',
                'periode' => '2028-02',
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ],
            [
                'balita_id' => $this->balita->id,
                'user_id' => $this->nakes->id,
                'jenis_vit' => 'Tablet Fe',
                'dosis' => 'Sesuai arahan',
                'date' => '2028-02-20',
                'periode' => '2028-03',
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ],
        ]);
        $jumlahSebelum = PemberianVitamin::count();

        $this->assertSame(0, Artisan::call('vitamin:audit-aturan'));
        $output = Artisan::output();

        $this->assertStringContainsString('Grup duplikat berdasarkan bulan tanggal: 1', $output);
        $this->assertStringContainsString('Periode tidak konsisten dengan tanggal: 1', $output);
        $this->assertSame($jumlahSebelum, PemberianVitamin::count());
    }

    public function test_form_tidak_menampilkan_kartu_duplikat_sebelum_benturan(): void
    {
        $this->actingAs($this->nakes)
            ->get(route('vitamin.create'))
            ->assertOk()
            ->assertDontSee('Catatan yang sudah ada');
    }

    private function buatBalita(string $tanggalLahir, string $nama): Balita
    {
        $orangTua = OrangTua::factory()->create();

        return Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'name' => $nama,
            'birth_date' => $tanggalLahir,
        ]);
    }

    private function data(array $lain = []): array
    {
        return array_merge([
            'balita_id' => $this->balita->id,
            'jenis_vit' => 'Vitamin A',
            'date' => '2028-02-10',
            'dosis' => '100.000 IU (kapsul biru)',
        ], $lain);
    }

    private function catatan(
        string $jenis,
        string $tanggal,
        ?Balita $balita = null
    ): PemberianVitamin {
        return PemberianVitamin::create([
            'balita_id' => ($balita ?? $this->balita)->id,
            'user_id' => $this->nakes->id,
            'jenis_vit' => $jenis,
            'dosis' => '100.000 IU (kapsul biru)',
            'date' => $tanggal,
        ]);
    }
}
