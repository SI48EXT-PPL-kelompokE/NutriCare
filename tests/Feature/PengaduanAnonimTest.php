<?php

namespace Tests\Feature;

use App\Models\OrangTua;
use App\Models\Pengaduan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * SCRUM-216 [KF-52]: Memastikan identitas pengirim aduan anonim tidak terlihat oleh petugas.
 */
class PengaduanAnonimTest extends TestCase
{
    use DatabaseTransactions;

    private const IDENTITAS = [
        'name' => 'Pengirim Rahasia Zulaikha',
        'nik' => '9990001112223334',
        'alamat' => 'Gang Tersembunyi Nomor 77',
        'kontak' => '089900011122',
    ];

    private User $petugas;

    private OrangTua $pengirim;

    protected function setUp(): void
    {
        parent::setUp();

        // Izin create diberikan agar form edit ikut teruji bila matriks hak akses diubah.
        $this->petugas = $this->userWithPermissions(Role::ADMIN, [
            'laporan' => ['can_create'],
            'pengaduan' => ['can_view', 'can_create', 'can_edit'],
        ]);
        $this->pengirim = OrangTua::factory()->create(self::IDENTITAS);
    }

    private function aduan(bool $anonim): Pengaduan
    {
        return Pengaduan::create([
            'orang_tua_id' => $this->pengirim->id,
            'kategori' => 'Layanan Posyandu',
            'judul' => 'Aduan uji identitas',
            'isi' => 'Isi aduan uji identitas.',
            'is_anonymous' => $anonim,
            'status' => 'baru',
        ]);
    }

    private function payload(array $atribut = []): array
    {
        return $atribut + [
            'kategori' => 'Data KMS',
            'judul' => 'Judul disunting petugas',
            'isi' => 'Isi disunting petugas.',
        ];
    }

    public function test_identitas_tidak_muncul_di_daftar_detail_dan_form_edit(): void
    {
        $aduan = $this->aduan(true);

        foreach (['index' => [], 'show' => $aduan->id, 'edit' => $aduan->id] as $halaman => $parameter) {
            $response = $this->actingAs($this->petugas)
                ->get(route("edukasi.pengaduan.{$halaman}", $parameter))
                ->assertOk()
                ->assertSee($aduan->nomor_tiket);

            foreach (self::IDENTITAS as $nilai) {
                $response->assertDontSee($nilai);
            }
        }
    }

    public function test_form_edit_anonim_tidak_memuat_dropdown_orang_tua(): void
    {
        $this->actingAs($this->petugas);

        $this->get(route('edukasi.pengaduan.edit', $this->aduan(true)->id))
            ->assertOk()
            ->assertDontSee('name="orang_tua_id"', false);
        $this->get(route('edukasi.pengaduan.edit', $this->aduan(false)->id))
            ->assertOk()
            ->assertSee('name="orang_tua_id"', false)
            ->assertSee(self::IDENTITAS['name']);
    }

    public function test_ekspor_tidak_memuat_identitas(): void
    {
        $aduan = $this->aduan(true);

        $csv = $this->actingAs($this->petugas)->get(route('edukasi.pengaduan.export'))->assertOk()->streamedContent();

        $this->assertStringContainsString($aduan->nomor_tiket, $csv);
        foreach (self::IDENTITAS as $nilai) {
            $this->assertStringNotContainsString($nilai, $csv);
        }
    }

    public function test_pencarian_nama_tidak_memunculkan_aduan_anonim(): void
    {
        $anonim = $this->aduan(true);
        $biasa = $this->aduan(false);
        $filter = ['q' => self::IDENTITAS['name']];
        $this->actingAs($this->petugas);

        $this->get(route('edukasi.pengaduan.index', $filter))
            ->assertOk()
            ->assertSee($biasa->nomor_tiket)
            ->assertDontSee($anonim->nomor_tiket);

        $csv = $this->get(route('edukasi.pengaduan.export', $filter))->streamedContent();
        $this->assertStringContainsString($biasa->nomor_tiket, $csv);
        $this->assertStringNotContainsString($anonim->nomor_tiket, $csv);
    }

    public function test_petugas_tidak_dapat_menghapus_pemilik_atau_membuka_anonimitas(): void
    {
        $orangLain = OrangTua::factory()->create();

        foreach ([['is_anonymous' => 1], ['is_anonymous' => 0, 'orang_tua_id' => $orangLain->id]] as $input) {
            $aduan = $this->aduan(true);
            $this->actingAs($this->petugas)
                ->put(route('edukasi.pengaduan.update', $aduan->id), $this->payload($input))
                ->assertRedirect(route('edukasi.pengaduan.index'));

            $aduan->refresh();
            $this->assertSame('Isi disunting petugas.', $aduan->isi);
            $this->assertTrue($aduan->is_anonymous);
            $this->assertSame($this->pengirim->id, $aduan->orang_tua_id);
        }
    }
}
