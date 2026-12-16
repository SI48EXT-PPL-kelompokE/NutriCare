<?php

namespace Tests\Feature;

use App\Http\Resources\BalitaResource;
use App\Models\Balita;
use App\Models\OrangTua;
use App\Models\PemberianVitamin;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ValidasiIntervalVitaminTest extends TestCase
{
    use RefreshDatabase;

    private User $nakes;

    private Balita $balita;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-05 10:00:00');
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
        $this->nakes = User::factory()->create(['role_id' => $role->id]);
        $this->balita = $this->buatBalita('2025-06-01');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_store_vitamin_a_pada_februari_dan_agustus_dengan_usia_dan_kapsul_sesuai(): void
    {
        $this->actingAs($this->nakes)->post(route('vitamin.store'), $this->dataPemberian([
            'date' => '2026-02-01',
            'dosis' => '100.000 IU (kapsul biru)',
        ]))->assertRedirect();

        $this->post(route('vitamin.store'), $this->dataPemberian([
            'date' => '2026-08-01',
            'dosis' => '200.000 IU (kapsul merah)',
        ]))->assertRedirect();

        $this->assertDatabaseHas('pemberian_vitamin', [
            'jenis_vit' => 'Vitamin A',
            'date' => '2026-02-01',
            'periode' => '2026-02',
            'dosis' => '100.000 IU (kapsul biru)',
        ]);
        $this->assertDatabaseHas('pemberian_vitamin', [
            'jenis_vit' => 'Vitamin A',
            'date' => '2026-08-01',
            'periode' => '2026-08',
            'dosis' => '200.000 IU (kapsul merah)',
        ]);
    }

    public function test_store_menolak_bulan_tidak_sesuai_dan_mempertahankan_input(): void
    {
        $response = $this->actingAs($this->nakes)
            ->from(route('vitamin.create'))
            ->post(route('vitamin.store'), $this->dataPemberian([
                'date' => '2026-03-01',
                'dosis' => '1 kapsul',
            ]));

        $response->assertRedirect(route('vitamin.create'))
            ->assertSessionHasErrors([
                'date' => 'Vitamin A hanya dapat dicatat pada bulan Februari atau Agustus (Bulan Vitamin A). Tanggal yang dipilih jatuh pada Maret 2026.',
            ])
            ->assertSessionHas('_old_input.date', '2026-03-01');
        $this->assertDatabaseCount('pemberian_vitamin', 0);
    }

    public function test_store_menolak_usia_di_luar_interval_dan_kapsul_tidak_sesuai(): void
    {
        $balitaMuda = $this->buatBalita('2025-10-01', 'Balita Empat Bulan');
        $this->actingAs($this->nakes)->post(route('vitamin.store'), $this->dataPemberian([
            'balita_id' => $balitaMuda->id,
            'date' => '2026-02-01',
            'dosis' => 'Dosis bebas',
        ]))->assertSessionHasErrors([
            'date' => 'Vitamin A diberikan pada balita usia 6 sampai 59 bulan. Usia balita pada tanggal pemberian: 4 bulan.',
        ]);
        $this->assertDatabaseCount('pemberian_vitamin', 0);

        $this->post(route('vitamin.store'), $this->dataPemberian([
            'date' => '2026-02-01',
            'dosis' => '200.000 IU (kapsul merah)',
        ]))->assertSessionHasErrors([
            'dosis' => 'Kapsul merah (200.000 IU) untuk anak usia 12 sampai 59 bulan. Usia balita pada tanggal pemberian: 8 bulan.',
        ]);
        $this->assertDatabaseCount('pemberian_vitamin', 0);
    }

    public function test_update_menolak_pelanggaran_tanpa_mengubah_data_lama_dan_menerima_update_valid(): void
    {
        $catatan = $this->buatCatatan($this->balita, [
            'date' => '2026-02-01',
            'periode' => '2026-02',
            'dosis' => '100.000 IU (kapsul biru)',
        ]);

        $this->actingAs($this->nakes)->put(route('vitamin.update', $catatan), $this->dataPemberian([
            'date' => '2026-03-01',
            'dosis' => '100.000 IU (kapsul biru)',
        ]))->assertSessionHasErrors('date');
        $this->assertDatabaseHas('pemberian_vitamin', [
            'id' => $catatan->id,
            'date' => '2026-02-01',
            'periode' => '2026-02',
            'dosis' => '100.000 IU (kapsul biru)',
        ]);

        $this->put(route('vitamin.update', $catatan), $this->dataPemberian([
            'date' => '2026-02-01',
            'dosis' => '200.000 IU (kapsul merah)',
        ]))->assertSessionHasErrors('dosis');
        $this->assertDatabaseHas('pemberian_vitamin', [
            'id' => $catatan->id,
            'date' => '2026-02-01',
            'dosis' => '100.000 IU (kapsul biru)',
        ]);

        $this->put(route('vitamin.update', $catatan), $this->dataPemberian([
            'date' => '2026-08-01',
            'dosis' => '200.000 IU (kapsul merah)',
        ]))->assertRedirect(route('vitamin.show', $catatan));
        $this->assertDatabaseHas('pemberian_vitamin', [
            'id' => $catatan->id,
            'date' => '2026-08-01',
            'periode' => '2026-08',
            'dosis' => '200.000 IU (kapsul merah)',
        ]);
    }

    public function test_jenis_tanpa_aturan_diterima_pada_bulan_dan_usia_apa_pun(): void
    {
        $balitaMuda = $this->buatBalita('2025-10-01', 'Balita Empat Bulan');
        foreach (['Tablet Fe', 'Obat Cacing'] as $jenis) {
            $this->actingAs($this->nakes)->post(route('vitamin.store'), $this->dataPemberian([
                'balita_id' => $balitaMuda->id,
                'jenis_vit' => $jenis,
                'date' => '2026-03-01',
                'dosis' => 'Sesuai arahan',
            ]))->assertRedirect();
        }

        $this->assertDatabaseCount('pemberian_vitamin', 2);
    }

    public function test_pelanggaran_pada_field_berbeda_ditampilkan_bersamaan(): void
    {
        $balitaMuda = $this->buatBalita('2025-10-01', 'Balita Empat Bulan');
        $this->actingAs($this->nakes)->post(route('vitamin.store'), $this->dataPemberian([
            'balita_id' => $balitaMuda->id,
            'date' => '2026-03-01',
            'dosis' => '100.000 IU (kapsul biru)',
        ]))->assertSessionHasErrors([
            'date' => 'Vitamin A hanya dapat dicatat pada bulan Februari atau Agustus (Bulan Vitamin A). Tanggal yang dipilih jatuh pada Maret 2026.',
            'dosis' => 'Kapsul biru (100.000 IU) untuk bayi usia 6 sampai 11 bulan. Usia balita pada tanggal pemberian: 5 bulan.',
        ]);
        $this->assertDatabaseCount('pemberian_vitamin', 0);
    }

    public function test_duplikat_setelah_lolos_interval_ditolak_sebelum_menyentuh_database(): void
    {
        $this->buatCatatan($this->balita, [
            'date' => '2026-02-01',
            'periode' => '2026-02',
        ]);

        $this->actingAs($this->nakes)
            ->from(route('vitamin.create'))
            ->post(route('vitamin.store'), $this->dataPemberian([
                'date' => '2026-02-15',
                'dosis' => '1 kapsul',
            ]))
            ->assertRedirect(route('vitamin.create'))
            ->assertSessionHasErrors([
                'jenis_vit' => "Balita ini sudah memiliki catatan Vitamin A pada Feb 2026 (tanggal 1 Feb 2026, dicatat oleh {$this->nakes->name}). Satu jenis hanya dapat dicatat satu kali dalam satu periode.",
            ]);
        $this->assertDatabaseCount('pemberian_vitamin', 1);
    }

    public function test_command_audit_melaporkan_tanpa_mengubah_data(): void
    {
        $balitaMuda = $this->buatBalita('2025-10-01', 'Balita Empat Bulan');
        $this->buatCatatan($this->balita, ['date' => '2026-03-01', 'periode' => '2026-03']);
        $this->buatCatatan($this->balita, [
            'date' => '2026-02-02',
            'periode' => '2026-02',
            'dosis' => '200.000 IU (kapsul merah)',
        ]);
        $this->buatCatatan($balitaMuda, [
            'date' => '2026-02-01',
            'periode' => '2026-02',
        ]);
        $jumlahSebelum = PemberianVitamin::count();

        $this->assertSame(0, Artisan::call('vitamin:audit-aturan'));
        $output = Artisan::output();
        $this->assertStringContainsString('Jumlah catatan: 3', $output);
        $this->assertStringContainsString('Pelanggaran bulan: 1', $output);
        $this->assertStringContainsString('Pelanggaran usia: 1', $output);
        $this->assertStringContainsString('Pelanggaran kapsul: 2', $output);
        $this->assertStringContainsString('Balita Empat Bulan', $output);

        $this->assertSame($jumlahSebelum, PemberianVitamin::count());
    }

    public function test_form_mengirimkan_aturan_json_ringkasan_dan_peringatan(): void
    {
        $response = $this->actingAs($this->nakes)->get(route('vitamin.create'));

        $response->assertOk()
            ->assertSee('data-aturan=', false)
            ->assertSee('bulan_pemberian', false)
            ->assertSee('usia_min_bulan', false)
            ->assertSee('Vitamin A: hanya Februari dan Agustus, balita usia 6 sampai 59 bulan')
            ->assertSee('Perhatian: tanggal ini tidak sesuai aturan dan akan ditolak saat disimpan.');
    }

    public function test_factory_menghasilkan_pilihan_vitamin_a_yang_sesuai_aturan(): void
    {
        $vitaminA = PemberianVitamin::factory()
            ->count(20)
            ->make()
            ->where('jenis_vit', 'Vitamin A');

        $this->assertNotEmpty($vitaminA);
        $aturan = config('vitamin.aturan.Vitamin A');

        foreach ($vitaminA as $catatan) {
            $usia = BalitaResource::calculateUsiaBulan($catatan->balita->birth_date, $catatan->date);
            $aturanKapsul = $aturan['kapsul'][$catatan->dosis] ?? null;

            $this->assertContains($catatan->date->month, $aturan['bulan_pemberian']);
            $this->assertGreaterThanOrEqual($aturan['usia_min_bulan'], $usia);
            $this->assertLessThanOrEqual($aturan['usia_maks_bulan'], $usia);
            if ($aturanKapsul !== null) {
                $this->assertGreaterThanOrEqual($aturanKapsul['usia_min_bulan'], $usia);
                $this->assertLessThanOrEqual($aturanKapsul['usia_maks_bulan'], $usia);
            }
        }
    }

    private function buatBalita(string $tanggalLahir, string $nama = 'Balita Uji Aturan'): Balita
    {
        $orangTua = OrangTua::factory()->create();

        return Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'name' => $nama,
            'birth_date' => $tanggalLahir,
        ]);
    }

    private function dataPemberian(array $lain = []): array
    {
        return array_merge([
            'balita_id' => $this->balita->id,
            'jenis_vit' => 'Vitamin A',
            'date' => '2026-02-01',
            'dosis' => '100.000 IU (kapsul biru)',
        ], $lain);
    }

    private function buatCatatan(Balita $balita, array $lain = []): PemberianVitamin
    {
        return PemberianVitamin::create(array_merge([
            'balita_id' => $balita->id,
            'user_id' => $this->nakes->id,
            'jenis_vit' => 'Vitamin A',
            'date' => '2026-02-01',
            'periode' => '2026-02',
            'dosis' => '100.000 IU (kapsul biru)',
        ], $lain));
    }
}
