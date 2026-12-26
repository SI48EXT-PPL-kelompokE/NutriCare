<?php

namespace Tests\Feature\Settings;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Tests\TestCase;

class RoleAndPermissionMatrixTest extends TestCase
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

    private function administrator(): User
    {
        $crud = ['can_view', 'can_create', 'can_edit', 'can_delete'];

        return $this->userWithPermissions(Role::ADMIN, [
            'akun' => $crud,
            'role' => $crud,
            'hak_akses' => $crud,
        ]);
    }

    /**
     * Skenario 1 (KF-05): Admin dapat melihat daftar role, jumlah akun, mencari, dan memfilter tipe role.
     */
    public function test_kf05_admin_can_list_search_and_filter_roles_by_type(): void
    {
        $admin = $this->administrator();
        Role::firstOrCreate(['name_role' => 'Kader Posyandu']);
        $customRole = Role::create([
            'name_role' => 'Analis Gizi Lapangan',
            'description' => 'Fokus evaluasi z-score lapangan',
        ]);
        User::factory()->count(2)->create(['role_id' => $customRole->id]);

        $this->actingAs($admin)
            ->get(route('settings.roles.index'))
            ->assertOk()
            ->assertSee('Analis Gizi Lapangan')
            ->assertSee('2 akun')
            ->assertSee(Role::ADMIN);

        // Filter hanya role bawaan sistem
        $this->get(route('settings.roles.index', ['type' => 'system']))
            ->assertOk()
            ->assertSee(Role::ADMIN)
            ->assertDontSee('Analis Gizi Lapangan');

        // Filter hanya role kustom + pencarian deskripsi
        $this->get(route('settings.roles.index', ['type' => 'custom', 'search' => 'z-score']))
            ->assertOk()
            ->assertSee('Analis Gizi Lapangan')
            ->assertDontSee('Kader Posyandu');
    }

    /**
     * Skenario 2 (KF-05): Admin dapat menambah dan mengubah role kustom, serta duplikat ditolak.
     */
    public function test_kf05_admin_can_create_and_update_custom_role(): void
    {
        $admin = $this->administrator();
        $this->actingAs($admin);

        $this->get(route('settings.roles.create'))->assertOk();

        $this->post(route('settings.roles.store'), [
            'name_role' => 'Koordinator Posyandu',
            'description' => 'Koordinasi jadwal posyandu kelurahan',
        ])->assertRedirect(route('settings.roles.index'))
            ->assertSessionHas('success', 'Role pengguna ditambahkan.');

        $role = Role::where('name_role', 'Koordinator Posyandu')->firstOrFail();

        // Duplikat nama role ditolak
        $this->post(route('settings.roles.store'), [
            'name_role' => 'Koordinator Posyandu',
        ])->assertSessionHasErrors(['name_role']);

        $this->get(route('settings.roles.edit', $role))
            ->assertOk()
            ->assertSee('Koordinator Posyandu');

        $this->patch(route('settings.roles.update', $role), [
            'name_role' => 'Koordinator Wilayah',
            'description' => 'Koordinasi wilayah binaan puskesmas',
        ])->assertRedirect(route('settings.roles.index'))
            ->assertSessionHas('success', 'Role pengguna diperbarui.');

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name_role' => 'Koordinator Wilayah',
            'description' => 'Koordinasi wilayah binaan puskesmas',
        ]);
    }

    /**
     * Skenario 3 (KF-05): Role bawaan sistem tidak boleh diubah namanya maupun dihapus.
     */
    public function test_kf05_system_role_cannot_be_renamed_or_deleted(): void
    {
        $admin = $this->administrator();
        $kaderRole = Role::firstOrCreate(['name_role' => 'Kader Posyandu']);

        $this->actingAs($admin);

        // Upaya mengubah name_role bawaan sistem ditolak oleh aturan prohibited
        $this->patch(route('settings.roles.update', $kaderRole), [
            'name_role' => 'Kader Diubah',
            'description' => 'Coba ubah sistem',
        ])->assertSessionHasErrors(['name_role']);

        // Upaya menghapus role bawaan sistem meskipun kosong tetap ditolak
        $this->delete(route('settings.roles.destroy', $kaderRole))
            ->assertRedirect(route('settings.roles.index'))
            ->assertSessionHas('warning', 'Role bawaan sistem tidak dapat dihapus.');

        $this->assertModelExists($kaderRole);
    }

    /**
     * Skenario 4 (KF-05): Role yang masih digunakan oleh akun tidak dapat dihapus.
     */
    public function test_kf05_role_still_assigned_to_user_cannot_be_deleted(): void
    {
        $admin = $this->administrator();
        $customRole = Role::create(['name_role' => 'Operator Data', 'description' => 'Input data dasar']);
        User::factory()->create(['role_id' => $customRole->id, 'active_status' => false]);

        $this->actingAs($admin)
            ->delete(route('settings.roles.destroy', $customRole))
            ->assertRedirect(route('settings.roles.index'))
            ->assertSessionHas('warning', 'Role masih digunakan oleh akun dan tidak dapat dihapus.');

        $this->assertModelExists($customRole);
    }

    /**
     * Skenario 5 (KF-05): Role kustom yang tidak memiliki akun dapat dihapus beserta relasi permission-nya.
     */
    public function test_kf05_unassigned_custom_role_can_be_deleted_along_with_permissions(): void
    {
        $admin = $this->administrator();
        $customRole = Role::create(['name_role' => 'Relawan Sementara', 'description' => 'Role uji hapus']);
        $customRole->permissions()->create([
            'name' => 'Artikel Edukasi',
            'module_name' => 'artikel',
            'can_view' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('settings.roles.destroy', $customRole))
            ->assertRedirect(route('settings.roles.index'))
            ->assertSessionHas('success', 'Role pengguna dihapus.');

        $this->assertModelMissing($customRole);
        $this->assertDatabaseMissing('permissions', ['role_id' => $customRole->id]);
    }

    /**
     * Skenario 6 (KF-06): Halaman Matriks Hak Akses menampilkan seluruh role dan seluruh modul Sprint 1-3.
     */
    public function test_kf06_permission_matrix_displays_roles_and_all_sprint3_modules(): void
    {
        $admin = $this->administrator();
        Role::firstOrCreate(['name_role' => 'Kader Posyandu']);
        Role::firstOrCreate(['name_role' => Role::RESIDENT]);

        $response = $this->actingAs($admin)
            ->get(route('settings.permissions.index'))
            ->assertOk()
            ->assertSee('Matriks Hak Akses')
            ->assertSee(Role::ADMIN)
            ->assertSee('Kader Posyandu')
            ->assertSee(Role::RESIDENT);

        foreach ([
            'Dashboard',
            'Data Balita',
            'Data Orang Tua',
            'KMS Digital',
            'Imunisasi',
            'Vitamin & Suplemen',
            'Paket PMT',
            'Stok Gudang PMT',
            'Distribusi PMT',
            'Jadwal Posyandu',
            'Presensi QR',
            'Reservasi Kunjungan',
            'Surat Rujukan',
            'Artikel Edukasi',
            'Konseling Gizi',
            'Pengaduan Warga',
            'Laporan & Ekspor',
        ] as $moduleLabel) {
            $response->assertSee($moduleLabel);
        }
    }

    /**
     * Skenario 7 (KF-06): Perubahan izin pada matriks langsung berlaku pada permintaan akun terkait berikutnya.
     */
    public function test_kf06_permission_matrix_changes_apply_immediately_on_next_request(): void
    {
        $admin = $this->administrator();
        $staff = $this->userWithPermissions('Tenaga Gizi', [
            'orang_tua' => ['can_view'],
        ]);

        // Awalnya belum punya izin lihat Data Balita maupun Stok Gudang PMT
        $this->actingAs($staff)->get(route('kependudukan.balita.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('pmt.stok.index'))->assertForbidden();

        // Admin memberikan izin lihat Data Balita dan Stok Gudang PMT melalui Matriks Hak Akses
        $this->actingAs($admin)
            ->put(route('settings.permissions.update'), [
                'changes' => [
                    ['role_id' => $staff->role_id, 'module' => 'balita', 'action' => 'can_view', 'enabled' => '1'],
                    ['role_id' => $staff->role_id, 'module' => 'stok_gudang', 'action' => 'can_view', 'enabled' => '1'],
                ],
            ])
            ->assertRedirect(route('settings.permissions.index'))
            ->assertSessionHas('success', 'Matriks hak akses disimpan.');

        $this->assertDatabaseHas('permissions', [
            'role_id' => $staff->role_id,
            'module_name' => 'balita',
            'can_view' => true,
        ]);
        $this->assertDatabaseHas('permissions', [
            'role_id' => $staff->role_id,
            'module_name' => 'stok_gudang',
            'can_view' => true,
        ]);

        // Request berikutnya oleh akun terkait langsung diizinkan
        $this->actingAs($staff->fresh())->get(route('kependudukan.balita.index'))->assertOk();
        $this->actingAs($staff->fresh())->get(route('pmt.stok.index'))->assertOk();

        // Admin mencabut kembali izin Data Balita
        $this->actingAs($admin)
            ->put(route('settings.permissions.update'), [
                'changes' => [
                    ['role_id' => $staff->role_id, 'module' => 'balita', 'action' => 'can_view', 'enabled' => '0'],
                ],
            ])
            ->assertRedirect(route('settings.permissions.index'));

        // Request berikutnya oleh akun terkait langsung ditolak lagi (403 Akses Ditolak)
        $this->actingAs($staff->fresh())
            ->get(route('kependudukan.balita.index'))
            ->assertForbidden()
            ->assertSee('Akses Ditolak');
    }

    /**
     * Skenario 8 (KF-06): Role Warga tidak dapat diberi izin modul staf, dan non-admin ditolak (403).
     */
    public function test_kf06_resident_role_cannot_be_granted_staff_module_permissions_and_non_admin_is_blocked(): void
    {
        $admin = $this->administrator();
        $residentRole = Role::firstOrCreate(['name_role' => Role::RESIDENT]);
        $nonAdmin = $this->userWithPermissions('Tenaga Gizi', [
            'role' => ['can_view'],
            'hak_akses' => ['can_view', 'can_edit'],
        ]);

        // Non-admin ditolak mengakses CRUD role maupun matriks hak akses (terblokir Gate manage-settings)
        $this->actingAs($nonAdmin)->get(route('settings.roles.index'))->assertForbidden()->assertSee('Akses Ditolak');
        $this->actingAs($nonAdmin)->get(route('settings.permissions.index'))->assertForbidden()->assertSee('Akses Ditolak');
        $this->actingAs($nonAdmin)->put(route('settings.permissions.update'))->assertForbidden();

        // Upaya admin memberi izin modul staf ke Warga / Orang Tua ditolak 403
        $this->actingAs($admin)
            ->put(route('settings.permissions.update'), [
                'changes' => [
                    ['role_id' => $residentRole->id, 'module' => 'stok_gudang', 'action' => 'can_view', 'enabled' => '1'],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('permissions', [
            'role_id' => $residentRole->id,
            'module_name' => 'stok_gudang',
        ]);
    }

    /**
     * Skenario 9 (KF-05): Pesan kesalahan validasi role pengguna tampil dalam bahasa Indonesia.
     */
    public function test_kf05_role_validation_returns_localized_indonesian_errors(): void
    {
        $admin = $this->administrator();
        $kaderRole = Role::firstOrCreate(['name_role' => 'Kader Posyandu']);
        Role::create(['name_role' => 'Operator Posyandu']);

        $this->actingAs($admin);

        // Nama role kosong
        $this->post(route('settings.roles.store'), ['name_role' => ''])
            ->assertSessionHasErrors(['name_role' => 'Nama role wajib diisi.']);

        // Duplikat nama role kustom
        $this->post(route('settings.roles.store'), ['name_role' => 'Operator Posyandu'])
            ->assertSessionHasErrors(['name_role' => 'Nama role sudah terdaftar.']);

        // Nama bentrok dengan role bawaan sistem
        $this->post(route('settings.roles.store'), ['name_role' => 'Kader Posyandu'])
            ->assertSessionHasErrors(['name_role' => 'Nama role sudah terdaftar.']);

        // Upaya mengubah nama role bawaan sistem
        $this->patch(route('settings.roles.update', $kaderRole), ['name_role' => 'Kader Baru'])
            ->assertSessionHasErrors(['name_role' => 'Nama role bawaan sistem tidak dapat diubah.']);

        // Deskripsi melebihi batas 1000 karakter
        $this->post(route('settings.roles.store'), [
            'name_role' => 'Role Deskripsi Panjang',
            'description' => str_repeat('a', 1001),
        ])->assertSessionHasErrors(['description' => 'Deskripsi role maksimal 1000 karakter.']);
    }

    /**
     * Skenario 10 (KF-06): Validasi menolak modul/aksi tidak valid, role tidak ditemukan (409),
     * dan tetap aman ketika tidak ada perubahan yang dikirim.
     */
    public function test_kf06_matrix_rejects_invalid_module_action_and_missing_role_gracefully(): void
    {
        $admin = $this->administrator();
        $kaderRole = Role::firstOrCreate(['name_role' => 'Kader Posyandu']);

        $this->actingAs($admin);

        // Modul tidak dikenal
        $this->put(route('settings.permissions.update'), [
            'changes' => [
                ['role_id' => $kaderRole->id, 'module' => 'modul_ngasal', 'action' => 'can_view', 'enabled' => '1'],
            ],
        ])->assertSessionHasErrors(['changes.0.module' => 'Modul hak akses yang dipilih tidak valid.']);

        // Aksi tidak dikenal
        $this->put(route('settings.permissions.update'), [
            'changes' => [
                ['role_id' => $kaderRole->id, 'module' => 'balita', 'action' => 'can_hack', 'enabled' => '1'],
            ],
        ])->assertSessionHasErrors(['changes.0.action' => 'Jenis aksi hak akses tidak valid.']);

        // Role sudah tidak ada di database -> 409 Conflict
        $this->put(route('settings.permissions.update'), [
            'changes' => [
                ['role_id' => 999999, 'module' => 'balita', 'action' => 'can_view', 'enabled' => '1'],
            ],
        ])->assertStatus(409);

        // Tanpa perubahan -> tetap berhasil redirect normal
        $this->put(route('settings.permissions.update'), ['changes' => []])
            ->assertRedirect(route('settings.permissions.index'))
            ->assertSessionHas('success', 'Matriks hak akses disimpan.');
    }
}
