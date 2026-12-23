<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\BarangPmt;
use App\Models\DistribusiPmt;
use App\Models\KomposisiPaketPmt;
use App\Models\OrangTua;
use App\Models\PaketPmt;
use App\Models\StokGudang;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DistribusiPmtCrudTest extends TestCase
{
    use DatabaseTransactions;

    protected const TINY_PNG_DATA_URI = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->userWithPermissions('Kader Posyandu', [
            'distribusi_pmt' => ['can_view', 'can_create', 'can_edit', 'can_delete'],
            'stok_gudang' => ['can_view'],
            'paket_pmt' => ['can_view'],
        ]));
    }

    protected function createFixtures(float $stockQty = 300): array
    {
        $orangTua = OrangTua::factory()->create(['name' => 'Ibu Feature Test']);
        $balita = Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'name' => 'Balita Feature PMT',
            'birth_date' => Carbon::today()->subMonths(15)->toDateString(),
            'qr_code' => 'QR-FEAT-BALITA-001',
        ]);

        $barang = BarangPmt::create([
            'nama' => 'Susu Balita Feature Test',
            'kategori' => 'Susu',
            'unit_type' => 'gram',
            'min_batas_stok' => 50,
            'energi_kcal' => 400,
            'protein' => 18,
            'lemak' => 14,
            'karbohidrat' => 50,
        ]);

        $paket = PaketPmt::create([
            'nama_paket_pmt' => 'Paket Pemulihan Feature Test',
            'min_age_target' => 6,
            'max_age_target' => 23,
            'unit_type' => 'paket',
            'status' => true,
            'total_energi_kcal' => 400,
            'total_protein' => 18,
            'total_lemak' => 14,
            'total_karbohidrat' => 50,
        ]);

        KomposisiPaketPmt::create([
            'paket_id' => $paket->id,
            'barang_id' => $barang->id,
            'jumlah' => 100,
            'unit_type' => 'gram',
        ]);

        $stok = StokGudang::create([
            'barang_id' => $barang->id,
            'no_batch' => 'BTC-FEAT-001',
            'date_in' => Carbon::today()->subDays(10),
            'exp_date' => Carbon::today()->addDays(45),
            'stock_qty' => $stockQty,
        ]);

        return [$balita, $paket, $barang, $stok];
    }

    public function test_index_page_loads_and_displays_kpi_cards_and_riwayat_distribusi(): void
    {
        $response = $this->get(route('pmt.distribusi.index'));

        $response->assertStatus(200);
        $response->assertSee('Daftar Riwayat Distribusi PMT');
        $response->assertSee('Total Paket PMT Tersalurkan');
        $response->assertSee('Catat Distribusi PMT');
    }

    public function test_scan_balita_endpoint_returns_balita_identity_and_recommended_packages(): void
    {
        [$balita] = $this->createFixtures();

        $response = $this->getJson(route('pmt.distribusi.scan-balita', ['code' => 'QR-FEAT-BALITA-001']));

        $response->assertStatus(200);
        $response->assertJson([
            'found' => true,
            'balita' => [
                'id' => $balita->id,
                'name' => 'Balita Feature PMT',
                'qr_code' => 'QR-FEAT-BALITA-001',
                'orang_tua_nama' => 'Ibu Feature Test',
            ],
        ]);
    }

    public function test_scan_balita_endpoint_returns_404_when_qr_not_found(): void
    {
        $response = $this->getJson(route('pmt.distribusi.scan-balita', ['code' => 'QR-INVALID-999999']));

        $response->assertStatus(404);
        $response->assertJson(['found' => false]);
    }

    public function test_preview_stock_endpoint_validates_sufficient_and_insufficient_stock(): void
    {
        [$balita, $paket] = $this->createFixtures(150);

        $okRes = $this->postJson(route('pmt.distribusi.preview-stock'), [
            'paket_id' => $paket->id,
            'jumlah' => 1,
            'balita_id' => $balita->id,
        ]);
        $okRes->assertStatus(200);
        $okRes->assertJson(['sufficient' => true]);

        $failRes = $this->postJson(route('pmt.distribusi.preview-stock'), [
            'paket_id' => $paket->id,
            'jumlah' => 5,
            'balita_id' => $balita->id,
        ]);
        $failRes->assertStatus(422);
        $failRes->assertJson(['sufficient' => false]);
    }

    public function test_store_creates_distribution_with_digital_signature_and_deducts_fefo_stock(): void
    {
        [$balita, $paket, , $stok] = $this->createFixtures(300);

        $response = $this->post(route('pmt.distribusi.store'), [
            'balita_id' => $balita->id,
            'paket_id' => $paket->id,
            'jumlah' => 2,
            'status' => 'selesai',
            'handover_date' => Carbon::today()->toDateString(),
            'signature_data' => self::TINY_PNG_DATA_URI,
            'catatan' => 'Diserahkan saat Posyandu Melati',
        ]);

        $response->assertRedirect(route('pmt.distribusi.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('distribusi_pmt', [
            'balita_id' => $balita->id,
            'paket_id' => $paket->id,
            'jumlah' => 2,
            'status' => 'selesai',
            'catatan' => 'Diserahkan saat Posyandu Melati',
        ]);

        $stok->refresh();
        $this->assertEquals(100.0, (float) $stok->stock_qty);
    }

    public function test_store_rejects_distribution_when_stock_is_insufficient(): void
    {
        [$balita, $paket, , $stok] = $this->createFixtures(50);

        $response = $this->post(route('pmt.distribusi.store'), [
            'balita_id' => $balita->id,
            'paket_id' => $paket->id,
            'jumlah' => 2,
            'status' => 'selesai',
            'handover_date' => Carbon::today()->toDateString(),
        ]);

        $response->assertRedirect(route('pmt.distribusi.index'));
        $response->assertSessionHasErrors(['jumlah']);
        $response->assertSessionHas('warning');

        $stok->refresh();
        $this->assertEquals(50.0, (float) $stok->stock_qty);
        $this->assertDatabaseMissing('distribusi_pmt', [
            'balita_id' => $balita->id,
            'paket_id' => $paket->id,
        ]);
    }

    public function test_show_page_and_bast_pdf_endpoint_render_successfully(): void
    {
        [$balita, $paket] = $this->createFixtures(300);

        $this->post(route('pmt.distribusi.store'), [
            'balita_id' => $balita->id,
            'paket_id' => $paket->id,
            'jumlah' => 1,
            'status' => 'selesai',
            'handover_date' => Carbon::today()->toDateString(),
            'signature_data' => self::TINY_PNG_DATA_URI,
        ]);

        $distribusi = DistribusiPmt::where('balita_id', $balita->id)->latest('id')->firstOrFail();

        $showRes = $this->get(route('pmt.distribusi.show', $distribusi));
        $showRes->assertStatus(200);
        $showRes->assertSee('Berita Acara Serah Terima PMT');
        $showRes->assertSee('Cetak BAST PDF');
        $showRes->assertSee('BTC-FEAT-001');

        $pdfRes = $this->get(route('pmt.distribusi.bast-pdf', $distribusi));
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        $downloadRes = $this->get(route('pmt.distribusi.bast-pdf', ['distribusi' => $distribusi, 'download' => 1]));
        $downloadRes->assertStatus(200);
        $this->assertStringContainsString('attachment', (string) $downloadRes->headers->get('content-disposition'));
    }

    public function test_save_signature_updates_digital_signature_on_distribution(): void
    {
        [$balita, $paket] = $this->createFixtures(300);

        $this->post(route('pmt.distribusi.store'), [
            'balita_id' => $balita->id,
            'paket_id' => $paket->id,
            'jumlah' => 1,
            'status' => 'selesai',
            'handover_date' => Carbon::today()->toDateString(),
        ]);

        $distribusi = DistribusiPmt::where('balita_id', $balita->id)->latest('id')->firstOrFail();
        $this->assertNull($distribusi->signature_data);

        $res = $this->patch(route('pmt.distribusi.signature', $distribusi), [
            'signature_data' => self::TINY_PNG_DATA_URI,
        ]);

        $res->assertRedirect(route('pmt.distribusi.show', $distribusi));
        $res->assertSessionHas('success');

        $distribusi->refresh();
        $this->assertEquals(self::TINY_PNG_DATA_URI, $distribusi->signature_data);

        // Uji penolakan format signature tidak valid
        $invalidRes = $this->patch(route('pmt.distribusi.signature', $distribusi), [
            'signature_data' => 'bukan-format-base64-gambar',
        ]);
        $invalidRes->assertSessionHasErrors(['signature_data']);
    }

    public function test_update_and_destroy_adjust_and_restore_stock_correctly(): void
    {
        [$balita, $paket, , $stok] = $this->createFixtures(400);

        $this->post(route('pmt.distribusi.store'), [
            'balita_id' => $balita->id,
            'paket_id' => $paket->id,
            'jumlah' => 1,
            'status' => 'selesai',
            'handover_date' => Carbon::today()->toDateString(),
        ]);

        $distribusi = DistribusiPmt::where('balita_id', $balita->id)->latest('id')->firstOrFail();
        $stok->refresh();
        $this->assertEquals(300.0, (float) $stok->stock_qty);

        // Update jumlah menjadi 3 paket (sisa harus menjadi 100)
        $updRes = $this->put(route('pmt.distribusi.update', $distribusi), [
            'balita_id' => $balita->id,
            'paket_id' => $paket->id,
            'jumlah' => 3,
            'status' => 'selesai',
            'handover_date' => Carbon::today()->toDateString(),
        ]);
        $updRes->assertRedirect(route('pmt.distribusi.index'));

        $stok->refresh();
        $this->assertEquals(100.0, (float) $stok->stock_qty);

        // Hapus distribusi (stok kembali ke 400)
        $delRes = $this->delete(route('pmt.distribusi.destroy', $distribusi));
        $delRes->assertRedirect(route('pmt.distribusi.index'));
        $delRes->assertSessionHas('success');

        $stok->refresh();
        $this->assertEquals(400.0, (float) $stok->stock_qty);
        $this->assertDatabaseMissing('distribusi_pmt', ['id' => $distribusi->id]);
    }

    public function test_unauthorized_role_cannot_access_distribusi_pmt(): void
    {
        $this->actingAs($this->userWithPermissions('Warga / Orang Tua', [
            'artikel' => ['can_view'],
        ]));

        $response = $this->get(route('pmt.distribusi.index'));
        $response->assertStatus(403);
    }
}
