<?php

namespace Tests\Browser;

use App\Models\BarangPmt;
use App\Models\PaketPmt;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PaketPmtTest extends DuskTestCase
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
        $role->permissions()->updateOrCreate(['module_name' => 'paket_pmt'], [
            'name' => 'Paket_pmt',
            'can_view' => true,
            'can_create' => true,
            'can_edit' => true,
            'can_delete' => true,
        ]);

        return User::factory()->create([
            'role_id' => $role->id,
            'email' => 'paket-dusk-' . uniqid() . '@example.test',
            'username' => 'paket-dusk-' . uniqid(),
            'password' => bcrypt('password'),
        ]);
    }

    /**
     * SCRUM-105 [KF-24]: Halaman daftar Master Paket PMT & filter sasaran usia.
     */
    public function test_daftar_master_paket_pmt_dan_filter_tampil(): void
    {
        $this->skipIfDuskUnavailable();
        $admin = $this->createAdminUser();

        try {
            $this->browse(function (Browser $browser) use ($admin): void {
                $browser->loginAs($admin)
                    ->visit(route('pmt.paket.index'))
                    ->assertSee('Daftar Master Paket PMT')
                    ->assertSee('TOTAL NUTRISI (KF-25)')
                    ->select('age_target', '6')
                    ->waitUntil('window.location.search.includes("age_target=6")', 5)
                    ->assertQueryStringHas('age_target', '6');
            });
        } finally {
            $this->cleanupUser($admin);
        }
    }

    /**
     * SCRUM-105 [KF-24] & SCRUM-108 [KF-25]: Buat paket PMT dengan kalkulasi nutrisi live & cek halaman detail.
     */
    public function test_buat_paket_pmt_dengan_kalkulasi_nutrisi_otomatis_dan_detail(): void
    {
        $this->skipIfDuskUnavailable();
        $admin = $this->createAdminUser();
        $barang = BarangPmt::firstOrFail();
        $namaPaket = 'Paket Dusk Nutrisi ' . uniqid();

        try {
            $this->browse(function (Browser $browser) use ($admin, $barang, $namaPaket): void {
                $browser->loginAs($admin)
                    ->visit(route('pmt.paket.create'))
                    ->assertSee('Estimasi Akumulasi Nilai Nutrisi')
                    ->type('#nama_paket_pmt', $namaPaket)
                    ->select('#unit_type', 'paket')
                    ->clear('#min_age_target')
                    ->type('#min_age_target', '6')
                    ->clear('#max_age_target')
                    ->type('#max_age_target', '23')
                    ->select('select[name="komposisi[0][barang_id]"]', (string) $barang->id)
                    ->type('input[name="komposisi[0][jumlah]"]', '200')
                    ->pause(300)
                    ->assertDontSeeIn('#liveTotalEnergi', '0.00')
                    ->press('Simpan Paket PMT')
                    ->waitForLocation(route('pmt.paket.index', [], false))
                    ->assertSee($namaPaket)
                    ->clickLink($namaPaket)
                    ->assertSee('Distribusi Makronutrien Paket')
                    ->assertSee('Komposisi Bahan Makanan');
            });
        } finally {
            $created = PaketPmt::where('nama_paket_pmt', $namaPaket)->first();
            if ($created) {
                $created->komposisiPaketPmt()->delete();
                $created->delete();
            }
            $this->cleanupUser($admin);
        }
    }

    /**
     * SCRUM-111 [KF-26]: Validasi kesesuaian usia sasaran PMT (< 6 bulan ditolak).
     */
    public function test_validasi_usia_sasaran_dibawah_6_bulan_ditolak_di_browser(): void
    {
        $this->skipIfDuskUnavailable();
        $admin = $this->createAdminUser();
        $barang = BarangPmt::firstOrFail();

        try {
            $this->browse(function (Browser $browser) use ($admin, $barang): void {
                $browser->loginAs($admin)
                    ->visit(route('pmt.paket.create'))
                    ->type('#nama_paket_pmt', 'Paket Usia Invalid Dusk')
                    ->select('select[name="komposisi[0][barang_id]"]', (string) $barang->id)
                    ->type('input[name="komposisi[0][jumlah]"]', '100');

                // Bypass HTML5 min="6" untuk menguji validasi server KF-26
                $browser->script("document.querySelector('#paketForm').setAttribute('novalidate', 'novalidate'); document.querySelector('#min_age_target').value = '4';");

                $browser->press('Simpan Paket PMT')
                    ->waitForText('ASI eksklusif', 5)
                    ->assertSee('ASI eksklusif');
            });
        } finally {
            PaketPmt::where('nama_paket_pmt', 'Paket Usia Invalid Dusk')->delete();
            $this->cleanupUser($admin);
        }
    }
}
