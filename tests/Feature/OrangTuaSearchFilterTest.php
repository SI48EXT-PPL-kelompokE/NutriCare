<?php

namespace Tests\Feature;

use App\Models\OrangTua;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Tests\TestCase;

class OrangTuaSearchFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (! isset(RefreshDatabaseState::$inMemoryConnections['sqlite'])) {
            RefreshDatabaseState::$migrated = false;
        }
    }

    public function createApplication()
    {
        $app = parent::createApplication();

        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.url', null);
        $app['config']->set('database.connections.sqlite.database', ':memory:');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->userWithPermissions('Kader Posyandu', [
            'orang_tua' => ['can_view', 'can_create', 'can_edit', 'can_delete'],
        ]));

        OrangTua::create([
            'nik' => '3273011001900001',
            'name' => 'Siti Aminah',
            'alamat' => 'Jl. Mawar No. 10, Kec. Coblong, Bandung 40132',
            'kontak' => '081211110001',
            'pregnancy_status' => 'hamil',
        ]);

        OrangTua::create([
            'nik' => '3273012002910002',
            'name' => 'Nurul Hidayah',
            'alamat' => 'Jl. Melati No. 4, Kec. Sukajadi, Bandung 40162',
            'kontak' => '081222220002',
            'pregnancy_status' => 'tidak_hamil',
        ]);

        OrangTua::create([
            'nik' => '3273013003920003',
            'name' => 'Rina Marlina',
            'alamat' => 'Jl. Anggrek No. 12, Kec. Coblong, Cimahi 40511',
            'kontak' => '081233330003',
            'pregnancy_status' => 'hamil',
        ]);
    }

    /**
     * Skenario 1 (KF-09): Pencarian berdasarkan nama orang tua di Web UI dan API.
     */
    public function test_search_by_name_works_on_web_and_api(): void
    {
        $this->get(route('kependudukan.orang-tua.index', ['search' => 'Nurul']))
            ->assertOk()
            ->assertSee('Nurul Hidayah')
            ->assertDontSee('Siti Aminah')
            ->assertDontSee('Rina Marlina');

        $this->getJson('/api/orang-tua?search=Nurul')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Nurul Hidayah');
    }

    /**
     * Skenario 2 (KF-09): Pencarian berdasarkan NIK orang tua di Web UI dan API.
     */
    public function test_search_by_nik_works_on_web_and_api(): void
    {
        $this->get(route('kependudukan.orang-tua.index', ['search' => '3273013003920003']))
            ->assertOk()
            ->assertSee('Rina Marlina')
            ->assertDontSee('Siti Aminah')
            ->assertDontSee('Nurul Hidayah');

        $this->getJson('/api/orang-tua?search=3273013003920003')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nik', '3273013003920003');
    }

    /**
     * Skenario 3 (KF-09): Filter berdasarkan status kehamilan di Web UI dan API.
     */
    public function test_filter_by_pregnancy_status_works_on_web_and_api(): void
    {
        $this->get(route('kependudukan.orang-tua.index', ['status' => 'tidak_hamil']))
            ->assertOk()
            ->assertSee('Nurul Hidayah')
            ->assertDontSee('Siti Aminah')
            ->assertDontSee('Rina Marlina');

        $this->getJson('/api/orang-tua?pregnancy_status=hamil')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    /**
     * Skenario 4 (KF-09): Filter berdasarkan wilayah/alamat di Web UI dan API serta opsi wilayah dinamis.
     */
    public function test_filter_by_wilayah_works_on_web_and_api_with_dynamic_options(): void
    {
        $response = $this->get(route('kependudukan.orang-tua.index', ['wilayah' => 'Cimahi']));
        $response->assertOk()
            ->assertSee('Rina Marlina')
            ->assertDontSee('Siti Aminah')
            ->assertDontSee('Nurul Hidayah')
            ->assertSee('<option value="Bandung"', false)
            ->assertSee('<option value="Cimahi" selected>', false);

        $this->getJson('/api/orang-tua?wilayah=Coblong')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    /**
     * Skenario 5 (KF-09): Kombinasi pencarian + filter status + filter wilayah bekerja bersamaan.
     */
    public function test_combined_search_status_and_wilayah_filters_work_together(): void
    {
        $this->get(route('kependudukan.orang-tua.index', [
            'search' => 'Siti',
            'status' => 'hamil',
            'wilayah' => 'Bandung',
        ]))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Nurul Hidayah')
            ->assertDontSee('Rina Marlina');

        $this->getJson('/api/orang-tua?search=Siti&pregnancy_status=hamil&wilayah=Bandung')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Siti Aminah');
    }

    /**
     * Skenario 6 (KF-09): Tombol Reset Filter tampil saat filter aktif, hasil kosong tampil ramah,
     * dan alias parameter legacy 'posyandu' tetap didukung.
     */
    public function test_reset_filter_button_empty_result_state_and_legacy_posyandu_alias(): void
    {
        // Tanpa filter aktif -> tombol Reset Filter tidak tampil
        $this->get(route('kependudukan.orang-tua.index'))
            ->assertOk()
            ->assertDontSee('Reset Filter');

        // Pencarian tanpa hasil -> pesan kosong ramah & tombol Reset Filter muncul
        $this->get(route('kependudukan.orang-tua.index', ['search' => 'TidakAdaNamaIni']))
            ->assertOk()
            ->assertSee('Tidak ada data orang tua ditemukan.')
            ->assertSee('Reset Filter');

        $this->getJson('/api/orang-tua?search=TidakAdaNamaIni')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Alias parameter legacy ?posyandu=Cimahi tetap menyaring alamat
        $this->get(route('kependudukan.orang-tua.index', ['posyandu' => 'Cimahi']))
            ->assertOk()
            ->assertSee('Rina Marlina')
            ->assertDontSee('Siti Aminah')
            ->assertDontSee('Nurul Hidayah')
            ->assertSee('Reset Filter');
    }
}
