<?php

namespace Tests\Feature\Settings;

use App\Models\Balita;
use App\Models\OrangTua;
use App\Models\PengukuranKms;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AkunPetugasCrudTest extends TestCase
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
     * Skenario 1 (KF-04): Admin dapat melihat daftar, mencari (nama/username/NIP), dan memfilter akun petugas;
     * akun warga tidak tampil di manajemen akun petugas.
     */
    public function test_admin_can_view_search_and_filter_staff_accounts(): void
    {
        $admin = $this->administrator();
        $nakesRole = Role::firstOrCreate(['name_role' => 'Nakes / Bidan']);
        $kaderRole = Role::firstOrCreate(['name_role' => 'Kader Posyandu']);
        $residentRole = Role::firstOrCreate(['name_role' => Role::RESIDENT]);

        $bidanAktif = User::factory()->create([
            'role_id' => $nakesRole->id,
            'name' => 'Bidan Ratna Sari',
            'username' => 'bidan.ratna',
            'nip' => '198801012015012001',
            'active_status' => true,
        ]);

        $kaderNonaktif = User::factory()->create([
            'role_id' => $kaderRole->id,
            'name' => 'Kader Tuti',
            'username' => 'kader.tuti',
            'nip' => '199002022018022002',
            'active_status' => false,
        ]);

        $wargaUser = User::factory()->create([
            'role_id' => $residentRole->id,
            'name' => 'Warga Biasa',
            'username' => 'warga.biasa',
        ]);

        $this->actingAs($admin)
            ->get(route('settings.accounts.index'))
            ->assertOk()
            ->assertSee($bidanAktif->name)
            ->assertSee($kaderNonaktif->name)
            ->assertDontSee($wargaUser->name);

        // Pencarian berdasarkan NIP
        $this->get(route('settings.accounts.index', ['search' => '198801012015012001']))
            ->assertOk()
            ->assertSee($bidanAktif->name)
            ->assertDontSee($kaderNonaktif->name);

        // Filter berdasarkan role dan status nonaktif
        $this->get(route('settings.accounts.index', ['role_id' => $kaderRole->id, 'status' => '0']))
            ->assertOk()
            ->assertSee($kaderNonaktif->name)
            ->assertDontSee($bidanAktif->name);
    }

    /**
     * Skenario 2 (KF-04): Admin dapat menambah akun petugas baru dan password tersimpan sebagai hash bcrypt.
     */
    public function test_admin_can_create_staff_account_with_bcrypt_hashed_password(): void
    {
        $admin = $this->administrator();
        $kaderRole = Role::firstOrCreate(['name_role' => 'Kader Posyandu']);
        $plainPassword = 'PasswordKader#2026';

        $this->actingAs($admin)
            ->get(route('settings.accounts.create'))
            ->assertOk();

        $this->post(route('settings.accounts.store'), [
            'name' => 'Kader Posyandu Melati',
            'username' => 'kader.melati',
            'email' => 'kader.melati@nutricare.test',
            'password' => $plainPassword,
            'role_id' => $kaderRole->id,
            'active_status' => '1',
            'nip' => '199203042020012003',
        ])->assertRedirect(route('settings.accounts.index'))
            ->assertSessionHas('success', 'Akun petugas ditambahkan.');

        $created = User::where('username', 'kader.melati')->firstOrFail();

        $this->assertNotSame($plainPassword, $created->password);
        $this->assertSame('bcrypt', Hash::info($created->password)['algoName']);
        $this->assertTrue(Hash::check($plainPassword, $created->password));
        $this->assertTrue($created->active_status);
        $this->assertNull($created->last_login);

        // Halaman detail menampilkan 'Belum masuk' dan tidak pernah membocorkan hash password
        $this->get(route('settings.accounts.show', $created))
            ->assertOk()
            ->assertSee('Kader Posyandu Melati')
            ->assertSee('Belum masuk')
            ->assertDontSee($created->password);
    }

    /**
     * Skenario 3 (KF-04): Validasi menolak username/email duplikat, password lemah, dan role Warga.
     */
    public function test_create_staff_account_validates_required_unique_and_resident_role(): void
    {
        $admin = $this->administrator();
        $residentRole = Role::firstOrCreate(['name_role' => Role::RESIDENT]);
        $nakesRole = Role::firstOrCreate(['name_role' => 'Nakes / Bidan']);

        User::factory()->create([
            'role_id' => $nakesRole->id,
            'username' => 'duplikat.user',
            'email' => 'duplikat@nutricare.test',
        ]);

        $this->actingAs($admin);

        // Username duplikat, email duplikat, password < 8 karakter, role Warga
        $this->post(route('settings.accounts.store'), [
            'name' => 'Akun Invalid',
            'username' => 'duplikat.user',
            'email' => 'duplikat@nutricare.test',
            'password' => 'short',
            'role_id' => $residentRole->id,
            'active_status' => '1',
        ])->assertSessionHasErrors(['username', 'email', 'password', 'role_id']);
    }

    /**
     * Skenario 4 (KF-04): Update akun petugas dengan password kosong mempertahankan password lama,
     * dan mengisi password baru menggantinya dengan hash bcrypt baru.
     */
    public function test_admin_can_update_staff_account_preserving_or_changing_password(): void
    {
        $admin = $this->administrator();
        $kaderRole = Role::firstOrCreate(['name_role' => 'Kader Posyandu']);
        $nakesRole = Role::firstOrCreate(['name_role' => 'Nakes / Bidan']);

        $staff = User::factory()->create([
            'role_id' => $kaderRole->id,
            'name' => 'Petugas Awal',
            'username' => 'petugas.awal',
            'email' => 'awal@nutricare.test',
            'password' => 'PasswordLama123!',
            'active_status' => true,
        ]);
        $originalHash = $staff->password;

        $this->actingAs($admin)
            ->get(route('settings.accounts.edit', $staff))
            ->assertOk()
            ->assertDontSee($originalHash);

        // Update tanpa mengubah password
        $this->patch(route('settings.accounts.update', $staff), [
            'name' => 'Petugas Diubah',
            'username' => 'petugas.awal',
            'email' => 'awal@nutricare.test',
            'password' => '',
            'role_id' => $nakesRole->id,
            'active_status' => '1',
        ])->assertRedirect(route('settings.accounts.index'));

        $staff->refresh();
        $this->assertSame('Petugas Diubah', $staff->name);
        $this->assertSame($nakesRole->id, $staff->role_id);
        $this->assertSame($originalHash, $staff->password);

        // Update dengan password baru
        $newPassword = 'PasswordBaru999!';
        $this->patch(route('settings.accounts.update', $staff), [
            'name' => 'Petugas Diubah',
            'username' => 'petugas.awal',
            'email' => 'awal@nutricare.test',
            'password' => $newPassword,
            'role_id' => $nakesRole->id,
            'active_status' => '0',
        ])->assertRedirect(route('settings.accounts.index'));

        $staff->refresh();
        $this->assertNotSame($originalHash, $staff->password);
        $this->assertTrue(Hash::check($newPassword, $staff->password));
        $this->assertFalse($staff->active_status);
    }

    /**
     * Skenario 5 (KF-04): Waktu login terakhir tercatat saat login dan tampil dengan format WIB.
     */
    public function test_last_login_is_recorded_on_login_and_displayed_in_wib(): void
    {
        $admin = $this->administrator();
        $kader = $this->userWithPermissions('Kader Posyandu', [
            'balita' => ['can_view'],
        ]);
        $plainPassword = 'KaderLoginPass123!';
        $kader->update([
            'name' => 'Kader Login Test',
            'password' => $plainPassword,
            'last_login' => null,
        ]);

        $this->assertNull($kader->fresh()->last_login);

        // Login sebagai kader
        $this->post(route('login.store'), [
            'username' => $kader->username,
            'password' => $plainPassword,
        ])->assertRedirect(route('kependudukan.balita.index'));

        $this->assertNotNull($kader->fresh()->last_login);

        // Logout lalu login sebagai admin untuk memeriksa tampilan last_login
        $this->post(route('logout'));

        $this->actingAs($admin)
            ->get(route('settings.accounts.index', ['search' => $kader->username]))
            ->assertOk()
            ->assertSee('Kader Login Test')
            ->assertSee('WIB');

        $this->get(route('settings.accounts.show', $kader))
            ->assertOk()
            ->assertSee('WIB');
    }

    /**
     * Skenario 6 (KF-04): Admin tidak dapat menurunkan role, menonaktifkan, atau menghapus akunnya sendiri.
     */
    public function test_admin_cannot_demote_deactivate_or_delete_own_account(): void
    {
        $admin = $this->administrator();
        $kaderRole = Role::firstOrCreate(['name_role' => 'Kader Posyandu']);

        $this->actingAs($admin);

        // Coba ubah role sendiri & nonaktifkan akun sendiri
        $this->patch(route('settings.accounts.update', $admin), [
            'name' => $admin->name,
            'username' => $admin->username,
            'email' => $admin->email,
            'password' => '',
            'role_id' => $kaderRole->id,
            'active_status' => '0',
        ])->assertSessionHasErrors(['role_id']);

        $this->assertSame(Role::ADMIN, $admin->fresh()->role->name_role);
        $this->assertTrue($admin->fresh()->active_status);

        // Coba hapus akun sendiri
        $this->delete(route('settings.accounts.destroy', $admin))
            ->assertSessionHas('warning', 'Akun yang sedang digunakan tidak dapat dihapus.');
        $this->assertModelExists($admin);
    }

    /**
     * Skenario 7 (KF-04): Akun tanpa relasi berhasil dihapus, sedangkan akun berelasi KMS ditolak aman.
     */
    public function test_admin_can_delete_unused_staff_account_and_is_blocked_if_linked_to_records(): void
    {
        $admin = $this->administrator();
        $kaderRole = Role::firstOrCreate(['name_role' => 'Kader Posyandu']);

        $unusedStaff = User::factory()->create(['role_id' => $kaderRole->id]);
        $linkedStaff = User::factory()->create(['role_id' => $kaderRole->id]);

        $orangTua = OrangTua::factory()->create();
        $balita = Balita::factory()->create(['orang_tua_id' => $orangTua->id]);
        PengukuranKms::create([
            'balita_id' => $balita->id,
            'user_id' => $linkedStaff->id,
            'date' => '2026-05-10',
            'berat_badan' => 9.20,
            'tinggi_badan' => 74.5,
            'status_gizi' => 'Normal',
        ]);

        $this->actingAs($admin);

        // Akun tanpa dependensi terhapus
        $this->delete(route('settings.accounts.destroy', $unusedStaff))
            ->assertRedirect(route('settings.accounts.index'))
            ->assertSessionHas('success', 'Akun petugas dihapus.');
        $this->assertModelMissing($unusedStaff);

        // Akun yang masih memiliki riwayat layanan ditolak dengan pesan peringatan
        $this->delete(route('settings.accounts.destroy', $linkedStaff))
            ->assertSessionHas('warning', 'Akun terhubung dengan catatan lain. Nonaktifkan akun untuk mempertahankan riwayat.');
        $this->assertModelExists($linkedStaff);
    }

    /**
     * Skenario 8 (KF-04 + KF-03): Guest diarahkan ke login dan role non-admin ditolak (403 Akses Ditolak).
     */
    public function test_non_admin_and_guest_cannot_access_staff_account_management(): void
    {
        $this->get(route('settings.accounts.index'))->assertRedirect(route('login'));

        $kader = $this->userWithPermissions('Kader Posyandu', [
            'akun' => ['can_view', 'can_create'],
        ]);

        $this->actingAs($kader)
            ->get(route('settings.accounts.index'))
            ->assertForbidden()
            ->assertSee('Akses Ditolak');
    }

    /**
     * Skenario 9 (KF-04): Pesan kesalahan validasi akun petugas tampil dalam bahasa Indonesia.
     */
    public function test_validation_errors_are_returned_in_indonesian_for_invalid_staff_account_payload(): void
    {
        $admin = $this->administrator();
        $this->actingAs($admin);

        // Input kosong seluruh field wajib
        $this->post(route('settings.accounts.store'), [])
            ->assertSessionHasErrors([
                'name' => 'Nama lengkap petugas wajib diisi.',
                'username' => 'Username wajib diisi.',
                'email' => 'Email wajib diisi.',
                'password' => 'Password wajib diisi.',
                'role_id' => 'Role petugas wajib dipilih.',
                'active_status' => 'Status aktif akun wajib dipilih.',
            ]);

        // Format username mengandung spasi/simbol, email tidak valid, password < 8 karakter, role tidak ada
        $this->post(route('settings.accounts.store'), [
            'name' => 'Petugas Salah Format',
            'username' => 'nama pakai spasi!',
            'email' => 'bukan-email',
            'password' => '12345',
            'role_id' => 999999,
            'active_status' => '1',
        ])->assertSessionHasErrors([
            'username' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'email' => 'Format email tidak valid.',
            'password' => 'Password minimal 8 karakter.',
            'role_id' => 'Role petugas yang dipilih tidak valid.',
        ]);
    }
}
