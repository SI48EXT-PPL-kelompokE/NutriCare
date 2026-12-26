<?php

namespace Tests\Browser;

use App\Models\Balita;
use App\Models\BarangPmt;
use App\Models\DistribusiPmt;
use App\Models\KomposisiPaketPmt;
use App\Models\OrangTua;
use App\Models\PaketPmt;
use App\Models\Role;
use App\Models\StokGudang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DistribusiPmtTest extends DuskTestCase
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

    protected function createKaderUser(): User
    {
        $role = Role::firstOrCreate(['name_role' => 'Kader Posyandu']);
        $role->permissions()->updateOrCreate(['module_name' => 'distribusi_pmt'], [
            'name' => 'Distribusi_pmt',
            'can_view' => true,
            'can_create' => true,
            'can_edit' => true,
            'can_delete' => true,
        ]);

        return User::factory()->create([
            'role_id' => $role->id,
            'email' => 'dist-dusk-' . uniqid() . '@example.test',
            'username' => 'dist-dusk-' . uniqid(),
            'password' => bcrypt('password'),
        ]);
    }

    protected function createFixtures(float $stockQty = 300): array
    {
        $uid = strtoupper(substr(uniqid(), -5));
        $orangTua = OrangTua::factory()->create(['name' => 'Ibu Dusk ' . $uid]);
        $balita = Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'name' => 'Balita Dusk ' . $uid,
            'birth_date' => Carbon::today()->subMonths(14)->toDateString(),
            'qr_code' => 'QR-DUSK-' . $uid,
        ]);
        $barang = BarangPmt::create([
            'nama' => 'Bahan Dusk ' . $uid,
            'kategori' => 'Makanan Jadi',
            'unit_type' => 'gram',
            'min_batas_stok' => 50,
            'energi_kcal' => 420,
            'protein' => 14,
            'lemak' => 12,
            'karbohidrat' => 60,
        ]);
        $paket = PaketPmt::create([
            'nama_paket_pmt' => 'Paket Dusk Dist ' . $uid,
            'min_age_target' => 6,
            'max_age_target' => 23,
            'unit_type' => 'paket',
            'status' => true,
            'total_energi_kcal' => 420,
            'total_protein' => 14,
            'total_lemak' => 12,
            'total_karbohidrat' => 60,
        ]);
        $komposisi = KomposisiPaketPmt::create([
            'paket_id' => $paket->id,
            'barang_id' => $barang->id,
            'jumlah' => 100,
            'unit_type' => 'gram',
        ]);
        $stok = StokGudang::create([
            'barang_id' => $barang->id,
            'no_batch' => 'BTC-DIST-DUSK-' . $uid,
            'date_in' => Carbon::today()->subDays(7),
            'exp_date' => Carbon::today()->addDays(45),
            'stock_qty' => $stockQty,
        ]);

        return [$orangTua, $balita, $barang, $paket, $komposisi, $stok];
    }

    protected function cleanupFixtures(array $fixtures, ?User $kader = null): void
    {
        [$orangTua, $balita, $barang, $paket, $komposisi, $stok] = $fixtures;
        DistribusiPmt::where('balita_id', $balita->id)->each(function (DistribusiPmt $d) {
            $d->detailDistribusiStok()->delete();
            $d->delete();
        });
        $komposisi->delete();
        $stok->delete();
        $paket->delete();
        $barang->delete();
        $balita->delete();
        $orangTua->delete();
        if ($kader) {
            DB::table('sessions')->where('user_id', $kader->id)->delete();
            $kader->delete();
        }
    }

    /**
     * SCRUM-129 [KF-32]: Halaman riwayat distribusi & verifikasi Scan QR Code balita.
     */
    public function test_halaman_riwayat_distribusi_dan_verifikasi_scan_qr_balita(): void
    {
        $this->skipIfDuskUnavailable();
        $kader = $this->createKaderUser();
        $fixtures = $this->createFixtures(300);
        [, $balita] = $fixtures;

        try {
            $this->browse(function (Browser $browser) use ($kader, $balita): void {
                $browser->loginAs($kader)
                    ->visit(route('pmt.distribusi.index'))
                    ->assertSee('Daftar Riwayat Distribusi PMT')
                    ->assertSee('Total Paket PMT Tersalurkan')
                    ->click('#btn-catat-distribusi')
                    ->waitFor('#distribusiModalBackdrop:not(.hidden)')
                    ->assertSee('Identifikasi Balita Penerima via Scan QR')
                    ->type('#distQrInput', $balita->qr_code)
                    ->click('#btnLookupQr')
                    ->waitForText('Balita Ditemukan:', 5)
                    ->assertSee($balita->name)
                    ->assertSelected('#distBalitaId', (string) $balita->id);
            });
        } finally {
            $this->cleanupFixtures($fixtures, $kader);
        }
    }

    /**
     * SCRUM-129 [KF-32] & SCRUM-132 [KF-33]: Catat distribusi baru dengan validasi stok FEFO live & potong otomatis.
     */
    public function test_catat_distribusi_pmt_validasi_stok_fefo_live_dan_potong_otomatis(): void
    {
        $this->skipIfDuskUnavailable();
        $kader = $this->createKaderUser();
        $fixtures = $this->createFixtures(300);
        [, $balita, , $paket, , $stok] = $fixtures;

        try {
            $this->browse(function (Browser $browser) use ($kader, $balita, $paket): void {
                $browser->loginAs($kader)
                    ->visit(route('pmt.distribusi.index'))
                    ->click('#btn-catat-distribusi')
                    ->waitFor('#distribusiModalBackdrop:not(.hidden)')
                    ->select('#distBalitaId', (string) $balita->id)
                    ->select('#distPaketId', (string) $paket->id)
                    ->clear('#distJumlah')
                    ->type('#distJumlah', '2')
                    ->waitForText('Stok Mencukupi (FEFO Siap)', 5)
                    ->click('#btnSubmitDistribusi')
                    ->waitForLocation(route('pmt.distribusi.index', [], false))
                    ->assertSee('berhasil dicatat')
                    ->assertSee($balita->name);
            });

            $stok->refresh();
            $this->assertEquals(100.0, (float) $stok->stock_qty);
        } finally {
            $this->cleanupFixtures($fixtures, $kader);
        }
    }

    /**
     * SCRUM-132 [KF-33]: Distribusi ditolak di antarmuka saat stok gudang tidak mencukupi.
     */
    public function test_distribusi_ditolak_di_ui_saat_stok_tidak_mencukupi(): void
    {
        $this->skipIfDuskUnavailable();
        $kader = $this->createKaderUser();
        $fixtures = $this->createFixtures(50); // Kurang dari 100g untuk 1 paket
        [, $balita, , $paket, , $stok] = $fixtures;

        try {
            $this->browse(function (Browser $browser) use ($kader, $balita, $paket): void {
                $browser->loginAs($kader)
                    ->visit(route('pmt.distribusi.index'))
                    ->click('#btn-catat-distribusi')
                    ->waitFor('#distribusiModalBackdrop:not(.hidden)')
                    ->select('#distBalitaId', (string) $balita->id)
                    ->select('#distPaketId', (string) $paket->id)
                    ->clear('#distJumlah')
                    ->type('#distJumlah', '2')
                    ->waitForText('Stok Tidak Mencukupi', 5)
                    ->click('#btnSubmitDistribusi')
                    ->waitForLocation(route('pmt.distribusi.index', [], false))
                    ->assertSee('stok gudang tidak mencukupi');
            });

            $stok->refresh();
            $this->assertEquals(50.0, (float) $stok->stock_qty);
        } finally {
            $this->cleanupFixtures($fixtures, $kader);
        }
    }

    /**
     * SCRUM-135 [KF-34]: Halaman detail distribusi menampilkan Canvas TTD digital & tombol BAST PDF.
     */
    public function test_halaman_detail_distribusi_canvas_ttd_dan_tautan_bast_pdf(): void
    {
        $this->skipIfDuskUnavailable();
        $kader = $this->createKaderUser();
        $fixtures = $this->createFixtures(300);
        [, $balita, , $paket] = $fixtures;

        $distribusi = DistribusiPmt::create([
            'balita_id' => $balita->id,
            'paket_id' => $paket->id,
            'user_id' => $kader->id,
            'jumlah' => 1,
            'status' => 'selesai',
            'handover_date' => Carbon::today()->toDateString(),
        ]);

        try {
            $urlPdf = route('pmt.distribusi.bast-pdf', $distribusi);

            $this->browse(function (Browser $browser) use ($kader, $distribusi, $balita, $urlPdf): void {
                $browser->loginAs($kader)
                    ->visit(route('pmt.distribusi.show', $distribusi))
                    ->assertSee('Berita Acara Serah Terima PMT')
                    ->assertSee($balita->name)
                    ->assertSee('Tanda Tangan Digital Penerima (KF-34)')
                    ->assertPresent('#detailSignatureCanvas')
                    ->assertAttribute('#btn-bast-pdf', 'href', $urlPdf)
                    ->assertAttribute('#btn-bast-pdf', 'target', '_blank');
            });
        } finally {
            $this->cleanupFixtures($fixtures, $kader);
        }
    }
}
