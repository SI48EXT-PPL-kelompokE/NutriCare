<?php

namespace Tests\Browser;

use App\Models\Role;
use App\Models\User;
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
        $duskSiap = @fsockopen('127.0.0.1', 9515, $errorNumber, $errorMessage, 0.2) !== false;

        if (! file_exists(base_path('vendor/laravel/dusk/bin/chromedriver-win.exe'))
            || ! $chromeTersedia
            || ! $duskSiap) {
            $this->markTestSkipped('Chrome atau ChromeDriver tidak tersedia untuk Laravel Dusk.');
        }
    }

    public function test_halaman_master_paket_pmt_dan_kalkulasi_nutrisi_otomatis_tampil(): void
    {
        $this->skipIfDuskUnavailable();

        $role = Role::firstOrCreate(['name_role' => 'Admin / Kepala Puskesmas']);
        $role->permissions()->updateOrCreate(['module_name' => 'paket_pmt'], [
            'name' => 'Paket_pmt',
            'can_view' => true,
            'can_create' => true,
            'can_edit' => true,
            'can_delete' => true,
        ]);

        $admin = User::factory()->create([
            'role_id' => $role->id,
            'email' => 'paket-pmt-dusk@example.test',
            'username' => 'paket-pmt-dusk',
            'password' => bcrypt('password'),
        ]);

        $this->browse(function (Browser $browser) use ($admin): void {
            $browser->visit(route('login'))
                ->type('#username', $admin->username)
                ->type('#password', 'password')
                ->press('Masuk ke Sistem')
                ->visit(route('pmt.paket.index'))
                ->assertSee('Daftar Master Paket PMT')
                ->assertSee('TOTAL NUTRISI (KF-25)')
                ->visit(route('pmt.paket.create'))
                ->assertSee('Estimasi Akumulasi Nilai Nutrisi');
        });
    }
}
