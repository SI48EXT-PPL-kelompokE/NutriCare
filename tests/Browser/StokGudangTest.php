<?php

namespace Tests\Browser;

use App\Models\BarangPmt;
use App\Models\Role;
use App\Models\StokGudang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class StokGudangTest extends DuskTestCase
{
    protected function skipIfDuskUnavailable(): void
    {
        $chromePaths = [
            'C:/Program Files/Google/Chrome/Application/chrome.exe',
            'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
        ];
        $chromeTersedia = collect($chromePaths)->contains(fn (string $path): bool => file_exists($path));

        if (! file_exists(base_path('vendor/laravel/dusk/bin/chromedriver-win.exe')) || ! $chromeTersedia) {
            $this->markTestSkipped('Chrome atau ChromeDriver tidak tersedia untuk Laravel Dusk.');
        }

        $duskSiap = false;
        for ($i = 0; $i < 15; $i++) {
            $fp = @fsockopen('127.0.0.1', 9515, $errorNumber, $errorMessage, 0.2);
            if ($fp !== false) {
                fclose($fp);
                $duskSiap = true;
                break;
            }
            usleep(200000);
        }

        if (! $duskSiap) {
            $this->markTestSkipped('Server ChromeDriver (port 9515) tidak aktif untuk Laravel Dusk.');
        }
    }

    protected function cleanupUser(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->delete();
    }

    protected function createAdminUser(): User
    {
        $role = Role::firstOrCreate(['name_role' => 'Admin / Kepala Puskesmas']);
        $role->permissions()->updateOrCreate(['module_name' => 'stok_gudang'], [
            'name' => 'Stok_gudang',
            'can_view' => true,
            'can_create' => true,
            'can_edit' => true,
            'can_delete' => true,
        ]);

        return User::factory()->create([
            'role_id' => $role->id,
            'email' => 'stok-dusk-' . uniqid() . '@example.test',
            'username' => 'stok-dusk-' . uniqid(),
            'password' => bcrypt('password'),
        ]);
    }

    /**
     * SCRUM-114 [KF-27], SCRUM-120 [KF-29], SCRUM-123 [KF-30]:
     * Verifikasi KPI gudang, penanda hampir kedaluwarsa (<=30 hari), dan stok kritis.
     */
    public function test_halaman_stok_gudang_kpi_dan_filter_hampir_ed_serta_stok_kritis(): void
    {
        $this->skipIfDuskUnavailable();
        $admin = $this->createAdminUser();

        $barang = BarangPmt::create([
            'nama' => 'Barang Dusk Alert ' . uniqid(),
            'kategori' => 'Makanan Jadi',
            'unit_type' => 'kotak',
            'min_batas_stok' => 100,
            'energi_kcal' => 450,
            'protein' => 10,
            'lemak' => 12,
            'karbohidrat' => 65,
        ]);
        $batchCode = 'BTC-DUSK-ED-' . strtoupper(substr(uniqid(), -5));
        $stok = StokGudang::create([
            'barang_id' => $barang->id,
            'no_batch' => $batchCode,
            'date_in' => Carbon::today()->subDays(5),
            'exp_date' => Carbon::today()->addDays(15),
            'stock_qty' => 35,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($admin, $batchCode): void {
                $browser->loginAs($admin)
                    ->visit(route('pmt.stok.index'))
                    ->assertSee('Daftar Stok Gudang')
                    ->assertSee('Total Stok PMT Tersedia')
                    ->assertSee('Mendekati Kedaluwarsa')
                    ->visit(route('pmt.stok.index', ['status' => 'hampir_ed', 'search' => $batchCode]))
                    ->assertSee($batchCode)
                    ->assertSee('Sisa 15 Hari')
                    ->visit(route('pmt.stok.index', ['status' => 'stok_kritis', 'search' => $batchCode]))
                    ->assertSee($batchCode)
                    ->assertSee('Stok Kritis');
            });
        } finally {
            $stok->delete();
            $barang->delete();
            $this->cleanupUser($admin);
        }
    }

    /**
     * SCRUM-114 [KF-27] & SCRUM-120 [KF-29]: Tambah stok barang masuk lewat modal & saldo otomatis bertambah.
     */
    public function test_tambah_batch_stok_baru_lewat_modal_dan_saldo_otomatis_bertambah(): void
    {
        $this->skipIfDuskUnavailable();
        $admin = $this->createAdminUser();
        $barang = BarangPmt::firstOrFail();
        $batchCode = 'BTC-DUSK-IN-' . strtoupper(substr(uniqid(), -5));

        try {
            $this->browse(function (Browser $browser) use ($admin, $barang, $batchCode): void {
                $browser->loginAs($admin)
                    ->visit(route('pmt.stok.index'))
                    ->press('Tambah Barang')
                    ->waitFor('#stokModalBackdrop:not(.hidden)')
                    ->select('#stokBarangId', (string) $barang->id)
                    ->clear('#stokNoBatch')
                    ->type('#stokNoBatch', $batchCode)
                    ->type('#stokQty', '180')
                    ->press('Simpan Stok Batch')
                    ->waitForLocation(route('pmt.stok.index', [], false))
                    ->assertSee('berhasil ditambahkan')
                    ->visit(route('pmt.stok.index', ['search' => $batchCode]))
                    ->assertSee($batchCode);
            });
        } finally {
            StokGudang::where('no_batch', $batchCode)->delete();
            $this->cleanupUser($admin);
        }
    }

    /**
     * SCRUM-117 [KF-28] & SCRUM-120 [KF-29]: Pengeluaran stok metode FEFO live preview & potong lintas batch.
     */
    public function test_pengeluaran_stok_metode_fefo_dengan_live_preview_dan_potong_otomatis(): void
    {
        $this->skipIfDuskUnavailable();
        $admin = $this->createAdminUser();

        $barang = BarangPmt::create([
            'nama' => 'Susu Dusk FEFO ' . uniqid(),
            'kategori' => 'Susu',
            'unit_type' => 'kotak',
            'min_batas_stok' => 20,
            'energi_kcal' => 500,
            'protein' => 20,
            'lemak' => 20,
            'karbohidrat' => 50,
        ]);
        $b1 = StokGudang::create([
            'barang_id' => $barang->id,
            'no_batch' => 'BTC-DF1-' . strtoupper(substr(uniqid(), -4)),
            'date_in' => Carbon::today()->subDays(20),
            'exp_date' => Carbon::today()->addDays(12),
            'stock_qty' => 40,
        ]);
        $b2 = StokGudang::create([
            'barang_id' => $barang->id,
            'no_batch' => 'BTC-DF2-' . strtoupper(substr(uniqid(), -4)),
            'date_in' => Carbon::today()->subDays(5),
            'exp_date' => Carbon::today()->addDays(90),
            'stock_qty' => 100,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($admin, $barang, $b1, $b2): void {
                $browser->loginAs($admin)
                    ->visit(route('pmt.stok.index'))
                    ->press('Catat Distribusi')
                    ->waitFor('#fefoModalBackdrop:not(.hidden)')
                    ->select('#fefoBarangId', (string) $barang->id)
                    ->type('#fefoJumlahKeluar', '55')
                    ->waitForText('Sisa Saldo: 85', 5)
                    ->assertSee($b1->no_batch)
                    ->assertSee($b2->no_batch)
                    ->press('Proses Pengeluaran FEFO')
                    ->waitForLocation(route('pmt.stok.index', [], false))
                    ->assertSee('Pengeluaran FEFO');
            });

            $b1->refresh();
            $b2->refresh();
            $this->assertEquals(0.0, (float) $b1->stock_qty);
            $this->assertEquals(85.0, (float) $b2->stock_qty);
        } finally {
            $b1->delete();
            $b2->delete();
            $barang->delete();
            $this->cleanupUser($admin);
        }
    }

    /**
     * SCRUM-126 [KF-31]: Modal scan barcode nomor batch menemukan detail batch & status FEFO.
     */
    public function test_scan_barcode_batch_modal_menemukan_batch(): void
    {
        $this->skipIfDuskUnavailable();
        $admin = $this->createAdminUser();
        $barang = BarangPmt::firstOrFail();
        $batchCode = 'BAR-DUSK-' . strtoupper(substr(uniqid(), -5));
        $stok = StokGudang::create([
            'barang_id' => $barang->id,
            'no_batch' => $batchCode,
            'date_in' => Carbon::today()->subDays(2),
            'exp_date' => Carbon::today()->addMonths(5),
            'stock_qty' => 95,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($admin, $barang, $batchCode): void {
                $browser->loginAs($admin)
                    ->visit(route('pmt.stok.index'))
                    ->press('Scan Batch')
                    ->waitFor('#barcodeModalBackdrop:not(.hidden)')
                    ->assertSee('Scan Barcode Nomor Batch')
                    ->type('#barcodeInputCode', $batchCode)
                    ->press('Cari Batch')
                    ->waitForTextIn('#barcodeScanResult', $batchCode, 5)
                    ->assertSeeIn('#barcodeScanResult', $barang->nama)
                    ->assertSeeIn('#barcodeScanResult', 'Tampilkan di Tabel');
            });
        } finally {
            $stok->delete();
            $this->cleanupUser($admin);
        }
    }
}
