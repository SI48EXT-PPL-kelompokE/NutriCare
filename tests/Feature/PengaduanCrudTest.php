<?php

namespace Tests\Feature;

use App\Models\OrangTua;
use App\Models\Pengaduan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengaduanCrudTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return $this->userWithPermissions(Role::ADMIN, [
            'artikel' => ['can_view'],
            'laporan' => ['can_create'],
            'pengaduan' => ['can_view', 'can_edit'],
        ]);
    }

    private function residentUser(): User
    {
        return $this->userWithPermissions(Role::RESIDENT, [
            'artikel' => ['can_view'],
            'pengaduan' => ['can_create'],
        ]);
    }

    /**
     * Memastikan admin dapat melihat daftar & ekspor pengaduan, namun tidak dapat mengakses pembuatan aduan warga.
     */
    public function test_index_page_loads_for_admin_without_create_access(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->get(route('edukasi.pengaduan.index'));

        $response->assertStatus(200);
        $response->assertSee('Pengaduan Warga');
        $response->assertSee('Ekspor Rekap');
        $response->assertSee('KATEGORI PENGADUAN');
        $response->assertSee('RINGKASAN PENGADUAN');
        $response->assertDontSee('Catat Pengaduan');
        $response->assertDontSee('Buat Pengaduan');

        $this->actingAs($admin)->get(route('edukasi.pengaduan.create'))->assertForbidden();
    }

    /**
     * Memastikan warga melihat tab Pengaduan Warga, tombol Buat Pengaduan, dan diblokir dari aksi admin.
     */
    public function test_resident_can_access_pengaduan_and_is_blocked_from_admin_actions(): void
    {
        $resident = $this->residentUser();
        $pengaduan = Pengaduan::create([
            'kategori' => 'Layanan Posyandu',
            'judul' => 'Uji Akses Warga',
            'isi' => 'Laporan anonim warga.',
            'is_anonymous' => true,
            'status' => 'baru',
        ]);

        $this->actingAs($resident)
            ->get(route('edukasi.artikel.index'))
            ->assertOk()
            ->assertSee('Pengaduan Warga');

        $this->actingAs($resident)
            ->get(route('edukasi.pengaduan.index'))
            ->assertOk()
            ->assertSee('Buat Pengaduan')
            ->assertDontSee('Ekspor Rekap')
            ->assertDontSee('Tanggapi');

        $this->actingAs($resident)
            ->get(route('edukasi.pengaduan.show', $pengaduan->id))
            ->assertForbidden();

        $this->actingAs($resident)->get(route('edukasi.pengaduan.export'))->assertForbidden();
        $this->actingAs($resident)->patch(route('edukasi.pengaduan.tanggapi', $pengaduan->id), [
            'status' => 'selesai',
            'catatan' => 'Tidak sah.',
        ])->assertForbidden();
    }

    /**
     * SCRUM-189 [KF-52]: Memastikan warga dapat mengirim pengaduan dengan opsi anonim.
     */
    public function test_resident_store_creates_anonymous_complaint(): void
    {
        $resident = $this->residentUser();

        $payload = [
            'kategori' => 'Distribusi PMT',
            'judul' => 'Keluhan Pembagian PMT Posyandu',
            'isi' => 'Pembagian PMT belum merata di meja 3.',
            'is_anonymous' => 1,
        ];

        $response = $this->actingAs($resident)->post(route('edukasi.pengaduan.store'), $payload);

        $response->assertRedirect(route('edukasi.pengaduan.index'));
        $this->assertDatabaseHas('pengaduan', [
            'judul' => 'Keluhan Pembagian PMT Posyandu',
            'is_anonymous' => true,
            'orang_tua_id' => null,
            'status' => 'baru',
        ]);
    }

    /**
     * SCRUM-186 [KF-51]: Memastikan warga dapat melampirkan foto bukti fisik dan tertaut ke profil orang tuanya.
     */
    public function test_resident_store_uploads_proof_photo_for_own_profile(): void
    {
        Storage::fake('public');

        $resident = $this->residentUser();
        $orangTua = OrangTua::create([
            'user_id' => $resident->id,
            'nik' => '3201010101990001',
            'name' => $resident->name,
            'alamat' => 'Posyandu Melati',
            'kontak' => '081234567890',
            'pregnancy_status' => 'tidak_hamil',
        ]);
        $file = UploadedFile::fake()->image('bukti_rusak.jpg', 600, 400)->size(500);

        $payload = [
            'kategori' => 'Layanan Posyandu',
            'judul' => 'Timbangan Bayi Rusak',
            'isi' => 'Timbangan di posyandu perlu dikalibrasi ulang.',
            'is_anonymous' => 0,
            'foto_bukti' => $file,
        ];

        $response = $this->actingAs($resident)->post(route('edukasi.pengaduan.store'), $payload);

        $response->assertRedirect(route('edukasi.pengaduan.index'));
        $pengaduan = Pengaduan::where('judul', 'Timbangan Bayi Rusak')->first();

        $this->assertNotNull($pengaduan);
        $this->assertSame($orangTua->id, $pengaduan->orang_tua_id);
        $this->assertNotNull($pengaduan->foto_bukti_path);
        Storage::disk('public')->assertExists($pengaduan->foto_bukti_path);
    }

    /**
     * SCRUM-183 [KF-50]: Memastikan admin dapat menanggapi pengaduan dan mengubah status.
     */
    public function test_admin_can_respond_and_update_status(): void
    {
        $admin = $this->adminUser();
        $pengaduan = Pengaduan::create([
            'kategori' => 'Data KMS',
            'judul' => 'Data Berat Badan Belum Masuk',
            'isi' => 'Mohon update penimbangan kemarin.',
            'status' => 'baru',
        ]);

        $response = $this->actingAs($admin)->patch(route('edukasi.pengaduan.tanggapi', $pengaduan->id), [
            'status' => 'selesai',
            'catatan' => 'Data penimbangan balita sudah diinputkan ke sistem KMS.',
        ]);

        $response->assertRedirect(route('edukasi.pengaduan.index'));
        $pengaduan->refresh();

        $this->assertEquals('selesai', $pengaduan->status);
        $this->assertEquals('Data penimbangan balita sudah diinputkan ke sistem KMS.', $pengaduan->catatan);
    }

    /**
     * Memastikan fungsi ekspor streaming rekap pengaduan menghasilkan file CSV bagi admin.
     */
    public function test_export_generates_csv(): void
    {
        $admin = $this->adminUser();
        $response = $this->actingAs($admin)->get(route('edukasi.pengaduan.export'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename=laporan_pengaduan_warga_', (string) $response->headers->get('Content-Disposition'));
    }

    /**
     * SCRUM-183 [KF-50]: Memastikan warga dapat mengubah pengaduan berstatus baru dan halaman detail menampilkan timeline status.
     */
    public function test_resident_can_edit_baru_complaint_and_cannot_edit_processed_complaint(): void
    {
        $resident = $this->residentUser();
        $orangTua = OrangTua::create([
            'user_id' => $resident->id,
            'nik' => '3201010101990002',
            'name' => $resident->name,
            'alamat' => 'Posyandu Anggrek',
            'kontak' => '081234567891',
            'pregnancy_status' => 'tidak_hamil',
        ]);

        $pengaduanBaru = Pengaduan::create([
            'orang_tua_id' => $orangTua->id,
            'kategori' => 'Antrean Posyandu',
            'judul' => 'Antrean Terlalu Lama',
            'isi' => 'Mohon penambahan kursi tunggu.',
            'is_anonymous' => false,
            'status' => 'baru',
        ]);

        $this->actingAs($resident)
            ->get(route('edukasi.pengaduan.show', $pengaduanBaru->id))
            ->assertOk()
            ->assertSee('Timeline Status Penanganan')
            ->assertSee('Baru (Diajukan)')
            ->assertSee('Diproses Petugas')
            ->assertSee('Edit Pengaduan')
            ->assertDontSee('Simpan Tanggapan');

        $this->actingAs($resident)
            ->get(route('edukasi.pengaduan.edit', $pengaduanBaru->id))
            ->assertOk()
            ->assertSee('Ubah Pengaduan #' . $pengaduanBaru->nomor_tiket);

        $this->actingAs($resident)
            ->put(route('edukasi.pengaduan.update', $pengaduanBaru->id), [
                'kategori' => 'Layanan Posyandu',
                'judul' => 'Antrean Posyandu Kurang Kursi',
                'isi' => 'Mohon tambah kursi tunggu di meja pendaftaran.',
                'is_anonymous' => 0,
            ])
            ->assertRedirect(route('edukasi.pengaduan.index'));

        $this->assertDatabaseHas('pengaduan', [
            'id' => $pengaduanBaru->id,
            'kategori' => 'Layanan Posyandu',
            'judul' => 'Antrean Posyandu Kurang Kursi',
        ]);

        $pengaduanDiproses = Pengaduan::create([
            'orang_tua_id' => $orangTua->id,
            'kategori' => 'Data KMS',
            'judul' => 'Sudah Diproses',
            'isi' => 'Sudah ditindaklanjuti petugas.',
            'status' => 'diproses',
        ]);

        $this->actingAs($resident)
            ->get(route('edukasi.pengaduan.edit', $pengaduanDiproses->id))
            ->assertForbidden();
        $this->actingAs($resident)
            ->put(route('edukasi.pengaduan.update', $pengaduanDiproses->id), [
                'kategori' => 'Data KMS',
                'judul' => 'Coba Ubah',
                'isi' => 'Tidak boleh diubah.',
            ])
            ->assertForbidden();
    }

    /**
     * SCRUM-183 [KF-50]: Memastikan admin dapat menghapus pengaduan beserta foto bukti, sementara warga ditolak.
     */
    public function test_admin_can_delete_complaint_and_resident_is_forbidden(): void
    {
        Storage::fake('public');

        $resident = $this->residentUser();
        $admin = $this->adminUser();
        $photoPath = UploadedFile::fake()->image('bukti_hapus.jpg')->store('pengaduan', 'public');

        $pengaduan = Pengaduan::create([
            'kategori' => 'Distribusi PMT',
            'judul' => 'Aduan Uji Hapus',
            'isi' => 'Data uji coba hapus pengaduan.',
            'is_anonymous' => true,
            'foto_bukti_path' => $photoPath,
            'status' => 'baru',
        ]);

        $this->actingAs($resident)
            ->delete(route('edukasi.pengaduan.destroy', $pengaduan->id))
            ->assertForbidden();
        $this->assertDatabaseHas('pengaduan', ['id' => $pengaduan->id]);

        $this->actingAs($admin)
            ->delete(route('edukasi.pengaduan.destroy', $pengaduan->id))
            ->assertRedirect(route('edukasi.pengaduan.index'));

        $this->assertDatabaseMissing('pengaduan', ['id' => $pengaduan->id]);
        Storage::disk('public')->assertMissing($photoPath);
    }

    /**
     * Membuat akun warga beserta profil orang tuanya.
     *
     * @return array{User, OrangTua}
     */
    private function wargaDenganProfil(): array
    {
        $warga = $this->residentUser();

        return [$warga, OrangTua::factory()->create(['user_id' => $warga->id])];
    }

    private function aduan(array $atribut = []): Pengaduan
    {
        return Pengaduan::create($atribut + [
            'kategori' => 'Layanan Posyandu',
            'judul' => 'Aduan Rahasia ' . uniqid(),
            'isi' => 'Isi asli aduan.',
            'is_anonymous' => true,
            'status' => 'baru',
        ]);
    }

    private function assertAksesWargaDitolak(User $warga, Pengaduan $pengaduan): void
    {
        $this->actingAs($warga)->get(route('edukasi.pengaduan.show', $pengaduan->id))->assertForbidden();
        $this->actingAs($warga)->get(route('edukasi.pengaduan.edit', $pengaduan->id))->assertForbidden();
        $this->actingAs($warga)->put(route('edukasi.pengaduan.update', $pengaduan->id), [
            'kategori' => 'Data KMS',
            'judul' => 'Judul diubah',
            'isi' => 'Isi diubah.',
            'is_anonymous' => 1,
        ])->assertForbidden();

        $this->assertDatabaseHas('pengaduan', [
            'id' => $pengaduan->id,
            'kategori' => $pengaduan->kategori,
            'judul' => $pengaduan->judul,
            'isi' => 'Isi asli aduan.',
        ]);
    }

    /**
     * SCRUM-216 [KF-52]: Memastikan warga lain ditolak membuka dan mengubah aduan anonim.
     */
    public function test_other_resident_cannot_open_or_change_anonymous_complaint(): void
    {
        [, $pemilik] = $this->wargaDenganProfil();
        [$wargaLain] = $this->wargaDenganProfil();

        $this->assertAksesWargaDitolak($wargaLain, $this->aduan(['orang_tua_id' => $pemilik->id]));
    }

    /**
     * SCRUM-216 [KF-50][KF-52]: Memastikan pengirim dapat melihat dan mengubah aduan anonimnya selama berstatus baru.
     */
    public function test_sender_can_view_and_edit_own_anonymous_complaint_while_new(): void
    {
        [$warga, $orangTua] = $this->wargaDenganProfil();
        $payload = [
            'kategori' => 'Distribusi PMT',
            'judul' => 'Aduan Anonim Milik Sendiri',
            'isi' => 'Isi awal.',
            'is_anonymous' => 1,
        ];

        $this->actingAs($warga)->post(route('edukasi.pengaduan.store'), $payload)
            ->assertRedirect(route('edukasi.pengaduan.index'));
        $pengaduan = Pengaduan::where('judul', $payload['judul'])->firstOrFail();
        $this->assertSame($orangTua->id, $pengaduan->orang_tua_id);

        $this->get(route('edukasi.pengaduan.show', $pengaduan->id))->assertOk()->assertSee('Edit Pengaduan');
        $this->get(route('edukasi.pengaduan.edit', $pengaduan->id))->assertOk();
        $this->put(route('edukasi.pengaduan.update', $pengaduan->id), ['isi' => 'Isi sudah diubah.'] + $payload)
            ->assertRedirect(route('edukasi.pengaduan.index'));

        $pengaduan->refresh();
        $this->assertSame('Isi sudah diubah.', $pengaduan->isi);
        $this->assertTrue($pengaduan->is_anonymous);
        $this->assertSame($orangTua->id, $pengaduan->orang_tua_id);

        $pengaduan->update(['status' => 'diproses']);
        $this->get(route('edukasi.pengaduan.show', $pengaduan->id))->assertOk();
        $this->get(route('edukasi.pengaduan.edit', $pengaduan->id))->assertForbidden();
        $this->put(route('edukasi.pengaduan.update', $pengaduan->id), $payload)->assertForbidden();
        $this->assertSame('Isi sudah diubah.', $pengaduan->fresh()->isi);
    }

    /**
     * SCRUM-216 [KF-52]: Memastikan aduan tanpa pemilik ditolak untuk warga dengan maupun tanpa profil orang tua.
     */
    public function test_residents_cannot_access_ownerless_complaint(): void
    {
        [$denganProfil] = $this->wargaDenganProfil();

        foreach ([$denganProfil, $this->residentUser()] as $warga) {
            foreach ([true, false] as $anonim) {
                $pengaduan = $this->aduan(['is_anonymous' => $anonim]);

                $this->assertAksesWargaDitolak($warga, $pengaduan);
                $this->actingAs($warga)->get(route('edukasi.pengaduan.index'))
                    ->assertOk()
                    ->assertDontSee($pengaduan->nomor_tiket);
            }
        }
    }

    /**
     * SCRUM-216 [KF-52]: Memastikan daftar warga memuat semua aduan miliknya, termasuk anonim, tanpa aduan warga lain.
     */
    public function test_resident_list_contains_only_own_complaints_including_anonymous(): void
    {
        [$warga, $orangTua] = $this->wargaDenganProfil();
        [, $orangTuaLain] = $this->wargaDenganProfil();
        $milikSendiri = $this->aduan(['is_anonymous' => false, 'orang_tua_id' => $orangTua->id]);
        $anonimSendiri = $this->aduan(['orang_tua_id' => $orangTua->id]);
        $anonim = $this->aduan(['orang_tua_id' => $orangTuaLain->id]);

        $this->actingAs($warga)->get(route('edukasi.pengaduan.index'))
            ->assertOk()
            ->assertSee($milikSendiri->nomor_tiket)
            ->assertSee($anonimSendiri->nomor_tiket)
            ->assertDontSee($anonim->nomor_tiket);
        $this->actingAs($this->adminUser())->get(route('edukasi.pengaduan.index'))
            ->assertOk()
            ->assertSee($anonim->nomor_tiket);
    }

    /**
     * SCRUM-216 [KF-52]: Memastikan petugas tetap dapat membuka dan menanggapi aduan anonim.
     */
    public function test_staff_can_open_and_respond_to_anonymous_complaint(): void
    {
        $admin = $this->adminUser();
        [, $pemilik] = $this->wargaDenganProfil();
        $pengaduan = $this->aduan(['orang_tua_id' => $pemilik->id]);

        $this->actingAs($admin)->get(route('edukasi.pengaduan.show', $pengaduan->id))->assertOk();
        $this->actingAs($admin)->patch(route('edukasi.pengaduan.tanggapi', $pengaduan->id), [
            'status' => 'diproses',
            'catatan' => 'Sedang ditindaklanjuti.',
        ])->assertRedirect(route('edukasi.pengaduan.index'));

        $this->assertSame('diproses', $pengaduan->fresh()->status);
        $this->assertSame($pemilik->id, $pengaduan->fresh()->orang_tua_id);
    }
}
