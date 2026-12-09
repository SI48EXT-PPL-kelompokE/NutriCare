<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\OrangTua;
use App\Models\PemberianVitamin;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PemberianVitaminCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $nakes;

    private User $kader;

    private Balita $balita;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-04-15 10:00:00');
        $this->nakes = $this->vitaminUser('Nakes / Bidan', ['view', 'create', 'edit', 'delete']);
        $this->kader = $this->vitaminUser('Kader Posyandu', ['view', 'create', 'edit', 'delete']);
        $orangTua = OrangTua::factory()->create([
            'nik' => '1234567890123456',
            'name' => 'Orang Tua Uji',
        ]);
        $this->balita = Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'name' => 'Balita Uji',
            'birth_date' => '2025-01-15',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_nakes_dan_kader_dapat_membuka_halaman_sedangkan_guest_dan_warga_ditolak(): void
    {
        $record = $this->record();
        $this->get(route('vitamin.index'))->assertRedirect(route('login'));

        $warga = $this->vitaminUser('Warga / Orang Tua', ['view', 'create']);
        $this->actingAs($warga)->get(route('vitamin.index'))->assertForbidden();

        foreach ([$this->nakes, $this->kader] as $petugas) {
            $this->actingAs($petugas)->get(route('vitamin.index'))->assertOk();
            $this->get(route('vitamin.create'))->assertOk();
            $this->get(route('vitamin.show', $record))->assertOk();
        }
    }

    public function test_admin_hanya_dapat_mengakses_jika_memiliki_permission_vitamin(): void
    {
        $admin = $this->vitaminUser('Admin / Kepala Puskesmas', []);
        $this->actingAs($admin)->get(route('vitamin.index'))->assertForbidden();

        $admin->role->permissions()->updateOrCreate(
            ['module_name' => 'vitamin'],
            ['name' => 'Vitamin', 'can_view' => true]
        );
        $admin->refresh();

        $this->actingAs($admin)->get(route('vitamin.index'))->assertOk();
    }

    public function test_store_menyimpan_petugas_periode_otomatis_dan_mengabaikan_periode_request(): void
    {
        $this->balita->update(['birth_date' => '2025-08-01']);

        $this->actingAs($this->nakes)
            ->post(route('vitamin.store'), [
                'balita_id' => $this->balita->id,
                'jenis_vit' => 'Vitamin A',
                'date' => '2026-02-01',
                'dosis' => '  100.000 IU (kapsul biru)  ',
                'periode' => '1999-01',
                'user_id' => 99999,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pemberian_vitamin', [
            'balita_id' => $this->balita->id,
            'user_id' => $this->nakes->id,
            'jenis_vit' => 'Vitamin A',
            'date' => '2026-02-01',
            'dosis' => '100.000 IU (kapsul biru)',
            'periode' => '2026-02',
        ]);
        $this->assertDatabaseMissing('pemberian_vitamin', ['user_id' => 99999]);
    }

    public function test_store_menolak_balita_jenis_tanggal_dan_dosis_yang_tidak_valid(): void
    {
        $this->actingAs($this->nakes)->post(route('vitamin.store'), [
            'balita_id' => 99999,
            'jenis_vit' => 'Vitamin C',
            'date' => '2026-04-16',
            'dosis' => str_repeat('x', 101),
        ])->assertSessionHasErrors(['balita_id', 'jenis_vit', 'date', 'dosis']);

        $this->post(route('vitamin.store'), [
            'balita_id' => $this->balita->id,
            'jenis_vit' => 'Vitamin A',
            'date' => '2025-01-14',
            'dosis' => '100 IU',
        ])->assertSessionHasErrors('date');

        $this->post(route('vitamin.store'), [
            'balita_id' => $this->balita->id,
            'jenis_vit' => 'Vitamin A',
            'date' => '2026-04-16',
            'dosis' => '100 IU',
        ])->assertSessionHasErrors('date');

        $this->post(route('vitamin.store'), [
            'balita_id' => $this->balita->id,
            'jenis_vit' => 'Vitamin A',
            'date' => '2026-02-01',
            'dosis' => '',
        ])->assertSessionHasErrors('dosis');

        $this->post(route('vitamin.store'), [])->assertSessionHasErrors([
            'balita_id', 'jenis_vit', 'date', 'dosis',
        ]);
    }

    public function test_update_menghitung_ulang_periode_dan_petugas_asli_tetap(): void
    {
        $record = $this->record(['date' => '2026-02-10', 'periode' => '2026-02']);
        $petugasLain = $this->vitaminUser('Nakes / Bidan', ['view', 'create', 'edit', 'delete']);

        $this->actingAs($petugasLain)
            ->put(route('vitamin.update', $record), [
                'balita_id' => $this->balita->id,
                'jenis_vit' => 'Tablet Fe',
                'date' => '2026-03-01',
                'dosis' => 'Sesuai arahan',
            ])
            ->assertRedirect(route('vitamin.show', $record));

        $this->assertDatabaseHas('pemberian_vitamin', [
            'id' => $record->id,
            'user_id' => $this->nakes->id,
            'jenis_vit' => 'Tablet Fe',
            'date' => '2026-03-01',
            'periode' => '2026-03',
        ]);
    }

    public function test_duplikat_store_dan_update_kembali_ke_form_dengan_pesan_tanpa_error_500(): void
    {
        $existing = $this->record(['date' => '2026-02-02', 'periode' => '2026-02']);
        $this->actingAs($this->nakes)
            ->from(route('vitamin.create'))
            ->post(route('vitamin.store'), [
                'balita_id' => $this->balita->id,
                'jenis_vit' => 'Vitamin A',
                'date' => '2026-02-20',
                'dosis' => '200.000 IU',
            ])
            ->assertRedirect(route('vitamin.create'))
            ->assertSessionHasErrors([
                'jenis_vit' => "Balita ini sudah memiliki catatan Vitamin A pada Feb 2026 (tanggal 2 Feb 2026, dicatat oleh {$this->nakes->name}). Satu jenis hanya dapat dicatat satu kali dalam satu periode.",
            ]);

        $otherMonth = $this->record(['date' => '2026-03-02', 'periode' => '2026-03']);
        $this->from(route('vitamin.edit', $otherMonth))
            ->put(route('vitamin.update', $otherMonth), [
                'balita_id' => $this->balita->id,
                'jenis_vit' => 'Vitamin A',
                'date' => '2026-02-21',
                'dosis' => '200.000 IU',
            ])
            ->assertRedirect(route('vitamin.edit', $otherMonth))
            ->assertSessionHasErrors('jenis_vit');

        $this->assertDatabaseCount('pemberian_vitamin', 2);
        $this->assertDatabaseHas('pemberian_vitamin', ['id' => $existing->id]);
    }

    public function test_jenis_berbeda_pada_bulan_sama_dan_jenis_sama_bulan_berbeda_diperbolehkan(): void
    {
        $this->record(['date' => '2026-02-02', 'periode' => '2026-02']);
        $this->actingAs($this->nakes)
            ->post(route('vitamin.store'), [
                'balita_id' => $this->balita->id,
                'jenis_vit' => 'Tablet Fe',
                'date' => '2026-02-20',
                'dosis' => 'Sesuai arahan',
            ])->assertRedirect();
        $this->post(route('vitamin.store'), [
            'balita_id' => $this->balita->id,
            'jenis_vit' => 'Vitamin A',
            'date' => '2025-08-01',
            'dosis' => '100.000 IU',
        ])->assertRedirect();

        $this->assertDatabaseCount('pemberian_vitamin', 3);
    }

    public function test_halaman_detail_menampilkan_riwayat_balita_dan_nik_hanya_bagi_yang_berhak(): void
    {
        $record = $this->record(['date' => '2026-02-02', 'periode' => '2026-02']);
        $this->actingAs($this->nakes)
            ->get(route('vitamin.show', $record))
            ->assertOk()
            ->assertSee('Riwayat Vitamin')
            ->assertSee('Balita Uji')
            ->assertDontSee('1234567890123456');

        $petugasDenganAkses = $this->vitaminUser('Nakes / Bidan', ['view', 'create', 'edit', 'delete']);
        $petugasDenganAkses->role->permissions()->updateOrCreate(
            ['module_name' => 'balita'],
            ['name' => 'Balita', 'can_view' => true]
        );
        $this->actingAs($petugasDenganAkses)
            ->get(route('vitamin.show', $record))
            ->assertSee('1234567890123456');
    }

    public function test_hapus_menghapus_catatan_secara_permanen(): void
    {
        $record = $this->record();
        $this->actingAs($this->nakes)
            ->delete(route('vitamin.destroy', $record))
            ->assertRedirect(route('vitamin.index'))
            ->assertSessionHas('success', 'Catatan vitamin berhasil dihapus.');

        $this->assertDatabaseMissing('pemberian_vitamin', ['id' => $record->id]);
    }

    public function test_pencarian_filter_balita_dan_rentang_tanggal_bekerja_dan_query_maksimal_delapan(): void
    {
        $record = $this->record(['date' => '2026-02-10', 'periode' => '2026-02']);
        $this->actingAs($this->nakes)->get(route('vitamin.index', ['search' => 'Orang Tua Uji']))
            ->assertOk()
            ->assertSee('Balita Uji');
        $this->get(route('vitamin.index', ['jenis_vit' => 'Vitamin A']))
            ->assertOk()
            ->assertSee('Vitamin A');
        $this->get(route('vitamin.index', [
            'tanggal_dari' => '2026-02-09',
            'tanggal_sampai' => '2026-02-11',
        ]))->assertOk()->assertSee('Balita Uji');
        $this->get(route('vitamin.index', ['balita_id' => $this->balita->id]))
            ->assertOk()
            ->assertSee('Balita Uji');

        DB::flushQueryLog();
        DB::enableQueryLog();
        $mulai = hrtime(true);
        $this->actingAs($this->nakes)->get(route('vitamin.index'))->assertOk();
        $durasiMs = (hrtime(true) - $mulai) / 1_000_000;
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();
        fwrite(STDOUT, sprintf("\nKinerja vitamin index: %.2f ms, %d query\n", $durasiMs, $jumlahQuery));

        $this->assertLessThan(2000, $durasiMs);
        $this->assertLessThanOrEqual(8, $jumlahQuery);
    }

    private function vitaminUser(string $roleName, array $actions): User
    {
        $role = Role::firstOrCreate(['name_role' => $roleName]);
        if ($actions !== []) {
            $role->permissions()->updateOrCreate(
                ['module_name' => 'vitamin'],
                ['name' => 'Vitamin'] + array_fill_keys(array_map(
                    fn (string $action): string => 'can_'.$action,
                    $actions
                ), true)
            );
        }

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function record(array $attributes = []): PemberianVitamin
    {
        return PemberianVitamin::create(array_merge([
            'balita_id' => $this->balita->id,
            'user_id' => $this->nakes->id,
            'jenis_vit' => 'Vitamin A',
            'dosis' => '100.000 IU',
            'date' => '2026-01-10',
        ], $attributes));
    }
}
