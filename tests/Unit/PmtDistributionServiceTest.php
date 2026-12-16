<?php

namespace Tests\Unit;

use App\Models\Balita;
use App\Models\BarangPmt;
use App\Models\DetailDistribusiStok;
use App\Models\DistribusiPmt;
use App\Models\KomposisiPaketPmt;
use App\Models\OrangTua;
use App\Models\PaketPmt;
use App\Models\StokGudang;
use App\Models\User;
use App\Services\PmtDistributionService;
use App\Services\PmtStockService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use InvalidArgumentException;
use Tests\TestCase;

class PmtDistributionServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected PmtDistributionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PmtDistributionService(new PmtStockService());
    }

    protected function createBalitaFixture(int $ageMonths = 18, string $qrCode = 'QR-UNIT-BALITA-001'): Balita
    {
        $orangTua = OrangTua::factory()->create();

        return Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'name' => 'Balita Distribusi Unit Test',
            'birth_date' => Carbon::today()->subMonths($ageMonths)->toDateString(),
            'qr_code' => $qrCode,
        ]);
    }

    protected function createPaketWithSingleIngredient(float $jumlahPerPaket = 100): array
    {
        $barang = BarangPmt::create([
            'nama' => 'Biskuit Distribusi Unit Test',
            'kategori' => 'Makanan Jadi',
            'unit_type' => 'gram',
            'min_batas_stok' => 50,
            'energi_kcal' => 450,
            'protein' => 10,
            'lemak' => 12,
            'karbohidrat' => 65,
        ]);

        $paket = PaketPmt::create([
            'nama_paket_pmt' => 'Paket Uji Distribusi FEFO',
            'min_age_target' => 6,
            'max_age_target' => 23,
            'unit_type' => 'paket',
            'status' => true,
            'total_energi_kcal' => 450,
            'total_protein' => 10,
            'total_lemak' => 12,
            'total_karbohidrat' => 65,
        ]);

        KomposisiPaketPmt::create([
            'paket_id' => $paket->id,
            'barang_id' => $barang->id,
            'jumlah' => $jumlahPerPaket,
            'unit_type' => 'gram',
        ]);

        return [$paket, $barang];
    }

    public function test_lookup_balita_by_qr_finds_matching_balita_and_returns_null_when_invalid(): void
    {
        $balita = $this->createBalitaFixture(14, 'QR-UNIK-998877');

        $found = $this->service->lookupBalitaByQr('QR-UNIK-998877');
        $this->assertNotNull($found);
        $this->assertEquals($balita->id, $found->id);

        $notFound = $this->service->lookupBalitaByQr('QR-TIDAK-ADA-000');
        $this->assertNull($notFound);
    }

    public function test_check_age_compatibility_detects_in_range_and_out_of_range_balita(): void
    {
        [$paket] = $this->createPaketWithSingleIngredient();

        $balitaCocok = $this->createBalitaFixture(12, 'QR-AGE-OK');
        $checkOk = $this->service->checkAgeCompatibility($balitaCocok, $paket);
        $this->assertTrue($checkOk['compatible']);
        $this->assertNull($checkOk['warning']);

        $balitaLuarRentang = $this->createBalitaFixture(36, 'QR-AGE-OVER');
        $checkOver = $this->service->checkAgeCompatibility($balitaLuarRentang, $paket);
        $this->assertFalse($checkOver['compatible']);
        $this->assertNotNull($checkOver['warning']);
    }

    public function test_create_distribution_deducts_stock_automatically_using_fefo_and_records_batch_details(): void
    {
        $balita = $this->createBalitaFixture(16, 'QR-FEFO-DIST');
        [$paket, $barang] = $this->createPaketWithSingleIngredient(100);
        $petugas = User::first() ?? User::factory()->create();

        $batchAwal = StokGudang::create([
            'barang_id' => $barang->id,
            'no_batch' => 'BTC-DIST-AWAL',
            'date_in' => Carbon::today()->subDays(20),
            'exp_date' => Carbon::today()->addDays(15),
            'stock_qty' => 150,
        ]);

        $batchAkhir = StokGudang::create([
            'barang_id' => $barang->id,
            'no_batch' => 'BTC-DIST-AKHIR',
            'date_in' => Carbon::today()->subDays(5),
            'exp_date' => Carbon::today()->addDays(90),
            'stock_qty' => 200,
        ]);

        // Salurkan 2 paket => butuh 200 gram (150 dari batchAwal, 50 dari batchAkhir)
        $distribusi = $this->service->createDistribution([
            'balita_id' => $balita->id,
            'paket_id' => $paket->id,
            'jumlah' => 2,
            'status' => 'selesai',
            'handover_date' => Carbon::today()->toDateString(),
        ], $petugas->id);

        $batchAwal->refresh();
        $batchAkhir->refresh();

        $this->assertEquals(0.0, (float) $batchAwal->stock_qty);
        $this->assertEquals(150.0, (float) $batchAkhir->stock_qty);

        $details = DetailDistribusiStok::where('distribusi_id', $distribusi->id)->get();
        $this->assertCount(2, $details);
        $this->assertEquals(150.0, (float) $details->firstWhere('stok_id', $batchAwal->id)->jumlah_diambil);
        $this->assertEquals(50.0, (float) $details->firstWhere('stok_id', $batchAkhir->id)->jumlah_diambil);
    }

    public function test_create_distribution_rejects_and_rolls_back_when_stock_is_insufficient(): void
    {
        $balita = $this->createBalitaFixture(12, 'QR-SHORTAGE');
        [$paket, $barang] = $this->createPaketWithSingleIngredient(100);
        $petugas = User::first() ?? User::factory()->create();

        $batch = StokGudang::create([
            'barang_id' => $barang->id,
            'no_batch' => 'BTC-KURANG',
            'date_in' => Carbon::today()->subDays(5),
            'exp_date' => Carbon::today()->addDays(60),
            'stock_qty' => 80, // Kurang dari 100 gram yang dibutuhkan
        ]);

        $countBefore = DistribusiPmt::count();

        try {
            $this->service->createDistribution([
                'balita_id' => $balita->id,
                'paket_id' => $paket->id,
                'jumlah' => 1,
                'status' => 'selesai',
                'handover_date' => Carbon::today()->toDateString(),
            ], $petugas->id);
            $this->fail('Seharusnya melempar InvalidArgumentException saat stok tidak mencukupi.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('stok gudang tidak mencukupi', $e->getMessage());
        }

        $batch->refresh();
        $this->assertEquals(80.0, (float) $batch->stock_qty);
        $this->assertEquals($countBefore, DistribusiPmt::count());
    }

    public function test_update_and_delete_distribution_restores_and_recalculates_stock_automatically(): void
    {
        $balita = $this->createBalitaFixture(15, 'QR-UPD-DEL');
        [$paket, $barang] = $this->createPaketWithSingleIngredient(100);
        $petugas = User::first() ?? User::factory()->create();

        $batch = StokGudang::create([
            'barang_id' => $barang->id,
            'no_batch' => 'BTC-RESTORE',
            'date_in' => Carbon::today()->subDays(10),
            'exp_date' => Carbon::today()->addDays(80),
            'stock_qty' => 500,
        ]);

        // Buat distribusi 2 paket (-200 -> sisa 300)
        $distribusi = $this->service->createDistribution([
            'balita_id' => $balita->id,
            'paket_id' => $paket->id,
            'jumlah' => 2,
            'status' => 'selesai',
            'handover_date' => Carbon::today()->toDateString(),
        ], $petugas->id);

        $batch->refresh();
        $this->assertEquals(300.0, (float) $batch->stock_qty);

        // Update menjadi 3 paket (restore 200 -> potong 300 -> sisa 200)
        $this->service->updateDistribution($distribusi, [
            'balita_id' => $balita->id,
            'paket_id' => $paket->id,
            'jumlah' => 3,
            'status' => 'selesai',
            'handover_date' => Carbon::today()->toDateString(),
        ]);

        $batch->refresh();
        $this->assertEquals(200.0, (float) $batch->stock_qty);

        // Hapus distribusi -> stok kembali penuh 500
        $this->service->deleteDistribution($distribusi);
        $batch->refresh();
        $this->assertEquals(500.0, (float) $batch->stock_qty);
        $this->assertDatabaseMissing('distribusi_pmt', ['id' => $distribusi->id]);
    }

    public function test_generate_bast_number_formats_consistently(): void
    {
        $distribusi = new DistribusiPmt([
            'handover_date' => '2026-12-09',
        ]);
        $distribusi->id = 42;

        $this->assertEquals('BAST-PMT/2026/12/0042', $this->service->generateBastNumber($distribusi));
    }
}
