<?php

namespace Tests\Feature\Auth;

use App\Models\Balita;
use App\Models\OrangTua;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleProtectionMiddlewareTest extends TestCase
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

    /**
     * Daftar seluruh rute halaman terproteksi lintas modul (Sprint 1-3).
     *
     * @return list<string>
     */
    private function protectedWebRouteNames(): array
    {
        return [
            'dashboard',
            'settings.accounts.index',
            'settings.roles.index',
            'settings.permissions.index',
            'kependudukan.balita.index',
            'kependudukan.orang-tua.index',
            'kms.index',
            'kms.anak-saya',
            'imunisasi.index',
            'vitamin.index',
            'pmt.paket.index',
            'pmt.stok.index',
            'pmt.distribusi.index',
            'edukasi.artikel.index',
            'edukasi.pengaduan.index',
            'konseling.index',
            'jadwal.index',
            'presensi.index',
            'reservasi.index',
            'rujukan.index',
        ];
    }

    /**
     * AC-1: Akses tanpa login ke seluruh modul diarahkan ke halaman login.
     */
    public function test_unauthenticated_access_across_all_modules_redirects_to_login(): void
    {
        $balita = Balita::factory()->create();

        foreach ($this->protectedWebRouteNames() as $routeName) {
            $this->get(route($routeName))->assertRedirect(route('login'));
        }

        // Rute detail balita lintas modul juga harus redirect ke login
        $this->get(route('kependudukan.balita.show', $balita))->assertRedirect(route('login'));
        $this->get(route('balita.pertumbuhan', $balita))->assertRedirect(route('login'));
        $this->get(route('balita.jadwal-imunisasi', $balita))->assertRedirect(route('login'));
        $this->get(route('balita.kartu-imunisasi', $balita))->assertRedirect(route('login'));

        // Rute API kependudukan tanpa login mengembalikan 401 Unauthorized
        $this->getJson('/api/balita')->assertUnauthorized();
        $this->getJson('/api/orang-tua')->assertUnauthorized();
    }

    /**
     * AC-2 & AC-3: Role tanpa hak akses diarahkan ke halaman Akses Ditolak (403) di seluruh modul.
     */
    public function test_role_without_permissions_is_shown_custom_403_access_denied_page_across_all_modules(): void
    {
        $unauthorizedRole = Role::create(['name_role' => 'Role Tanpa Hak']);
        $user = User::factory()->create([
            'role_id' => $unauthorizedRole->id,
            'active_status' => true,
        ]);
        $balita = Balita::factory()->create();

        $this->actingAs($user);

        foreach ($this->protectedWebRouteNames() as $routeName) {
            $response = $this->get(route($routeName));
            $response->assertForbidden()
                ->assertSee('Akses Ditolak')
                ->assertSee('Kembali ke Halaman Utama')
                ->assertSee('Role Tanpa Hak');
        }

        // Rute terkait balita lintas modul juga mengembalikan halaman 403 kustom
        foreach ([
            route('kependudukan.balita.show', $balita),
            route('balita.pertumbuhan', $balita),
            route('balita.jadwal-imunisasi', $balita),
            route('balita.kartu-imunisasi', $balita),
        ] as $url) {
            $this->get($url)
                ->assertForbidden()
                ->assertSee('Akses Ditolak')
                ->assertSee('Kembali ke Halaman Utama');
        }

        // Request JSON ke API tetap mengembalikan JSON 403
        $this->getJson('/api/balita')->assertForbidden()->assertJsonStructure(['message']);
        $this->getJson('/api/orang-tua')->assertForbidden()->assertJsonStructure(['message']);
    }

    /**
     * AC-3: Proteksi lintas role sesuai kewenangan modul masing-masing.
     */
    public function test_cross_role_access_enforces_module_boundaries_correctly(): void
    {
        $admin = $this->userWithPermissions(Role::ADMIN, [
            'akun' => ['can_view'],
            'paket_pmt' => ['can_view'],
        ]);

        $warga = $this->userWithPermissions(Role::RESIDENT, [
            'artikel' => ['can_view'],
            'konseling' => ['can_create'],
        ]);
        OrangTua::factory()->create(['user_id' => $warga->id]);

        $kader = $this->userWithPermissions('Kader Posyandu', [
            'balita' => ['can_view'],
        ]);

        // Admin tidak boleh mengakses portal khusus warga (/kms-anak-saya)
        $this->actingAs($admin)
            ->get(route('kms.anak-saya'))
            ->assertForbidden()
            ->assertSee('Akses Ditolak')
            ->assertSee('Kembali ke Halaman Utama');

        // Warga tidak boleh membuka modul khusus petugas/admin
        $this->actingAs($warga);
        foreach ([
            'settings.accounts.index',
            'dashboard',
            'kependudukan.balita.index',
            'presensi.index',
            'rujukan.index',
            'pmt.paket.index',
            'pmt.stok.index',
            'pmt.distribusi.index',
        ] as $forbiddenForWarga) {
            $this->get(route($forbiddenForWarga))
                ->assertForbidden()
                ->assertSee('Akses Ditolak')
                ->assertSee('Kembali ke Halaman Utama');
        }

        // Warga yang memiliki data OrangTua dapat membuka halaman khusus warga
        $this->get(route('kms.anak-saya'))->assertOk();
        $this->get(route('reservasi.index'))->assertOk();
        $this->get(route('jadwal.index'))->assertOk();

        // Kader Posyandu berizin dapat membuka halaman balita dan presensi
        $this->actingAs($kader);
        $this->get(route('kependudukan.balita.index'))->assertOk();
        $this->get(route('presensi.index'))->assertOk();
    }

    /**
     * Pengujian middleware alias 'role' (EnsureRoleAccess) untuk proteksi berbasis role secara langsung.
     */
    public function test_role_middleware_alias_protects_routes_by_role_and_active_status(): void
    {
        Route::middleware(['web', 'role:Admin / Kepala Puskesmas'])
            ->get('/_test/role-admin-only', fn () => response('ok'));

        $admin = $this->userWithPermissions(Role::ADMIN, []);
        $kader = $this->userWithPermissions('Kader Posyandu', []);
        $inactiveAdmin = User::factory()->create([
            'role_id' => $admin->role_id,
            'active_status' => false,
        ]);

        // Guest -> login
        $this->get('/_test/role-admin-only')->assertRedirect(route('login'));

        // Role berbeda -> halaman 403 Akses Ditolak
        $this->actingAs($kader)
            ->get('/_test/role-admin-only')
            ->assertForbidden()
            ->assertSee('Akses Ditolak')
            ->assertSee('Kembali ke Halaman Utama');

        // Akun admin nonaktif -> EnsureActiveSession (middleware web) memutus sesi & arahkan ke login
        $this->actingAs($inactiveAdmin)
            ->get('/_test/role-admin-only')
            ->assertRedirect(route('login'));

        // Admin aktif -> 200 OK
        $this->actingAs($admin)
            ->get('/_test/role-admin-only')
            ->assertOk()
            ->assertSee('ok');
    }

    /**
     * AC-2 & AC-3: Aksi tulis (POST/PUT) lintas modul ditolak 403 bagi role tanpa hak akses.
     */
    public function test_write_actions_across_modules_are_blocked_for_unauthorized_roles(): void
    {
        $unauthorizedRole = Role::create(['name_role' => 'Role Tanpa Izin Tulis']);
        $unauthorizedUser = User::factory()->create([
            'role_id' => $unauthorizedRole->id,
            'active_status' => true,
        ]);

        $warga = $this->userWithPermissions(Role::RESIDENT, [
            'artikel' => ['can_view'],
        ]);

        foreach ([$unauthorizedUser, $warga] as $user) {
            $this->actingAs($user);

            // Endpoint API tulis -> JSON 403
            $this->postJson('/api/balita', [])->assertForbidden()->assertJsonStructure(['message']);
            $this->postJson('/api/orang-tua', [])->assertForbidden()->assertJsonStructure(['message']);

            // Endpoint web tulis lintas modul -> 403 halaman Akses Ditolak
            foreach ([
                ['POST', route('settings.accounts.store')],
                ['POST', route('settings.roles.store')],
                ['PUT', route('settings.permissions.update')],
                ['POST', route('pmt.paket.store')],
                ['POST', route('pmt.stok.store')],
                ['POST', route('presensi.check-in')],
            ] as [$method, $url]) {
                $this->call($method, $url)
                    ->assertForbidden()
                    ->assertSee('Akses Ditolak')
                    ->assertSee('Kembali ke Halaman Utama');
            }
        }
    }

    /**
     * AC-2: Middleware alias 'role' mengembalikan JSON 401/403 untuk request API
     * dan menampilkan seluruh elemen halaman kustom 403 untuk request web.
     */
    public function test_role_middleware_alias_returns_json_401_and_403_for_api_and_complete_403_view_for_web(): void
    {
        Route::middleware(['web', 'role:Admin / Kepala Puskesmas'])
            ->get('/_test/api-or-web-admin', fn () => response()->json(['status' => 'ok']));

        $kader = $this->userWithPermissions('Kader Posyandu', []);

        // Guest dengan Accept: application/json -> JSON 401
        $this->getJson('/_test/api-or-web-admin')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);

        // Role non-admin dengan Accept: application/json -> JSON 403
        $this->actingAs($kader)
            ->getJson('/_test/api-or-web-admin')
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        // Role non-admin melalui browser (web) -> halaman kustom 403 lengkap
        $this->actingAs($kader)
            ->get('/_test/api-or-web-admin')
            ->assertForbidden()
            ->assertSee('Kode Error 403')
            ->assertSee('Portal NutriCare')
            ->assertSee('Akses Ditolak')
            ->assertSee('Kembali ke Halaman Utama')
            ->assertSee('Halaman Sebelumnya')
            ->assertSee('Keluar');
    }
}
