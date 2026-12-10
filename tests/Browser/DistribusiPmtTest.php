<?php

namespace Tests\Browser;

use App\Models\DistribusiPmt;
use App\Models\Role;
use App\Models\User;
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
        $duskSiap = @fsockopen('127.0.0.1', 9515, $errorNumber, $errorMessage, 0.2) !== false;

        if (! file_exists(base_path('vendor/laravel/dusk/bin/chromedriver-win.exe'))
            || ! $chromeTersedia
            || ! $duskSiap) {
            $this->markTestSkipped('Chrome atau ChromeDriver tidak tersedia untuk Laravel Dusk.');
        }
    }

    public function test_halaman_riwayat_distribusi_modal_qr_dan_tombol_bast_pdf_tersedia(): void
    {
        $this->skipIfDuskUnavailable();

        $role = Role::firstOrCreate(['name_role' => 'Kader Posyandu']);
        $role->permissions()->updateOrCreate(['module_name' => 'distribusi_pmt'], [
            'name' => 'Distribusi_pmt',
            'can_view' => true,
            'can_create' => true,
            'can_edit' => true,
            'can_delete' => true,
        ]);

        $kader = User::factory()->create([
            'role_id' => $role->id,
            'email' => 'distribusi-pmt-dusk@example.test',
            'username' => 'distribusi-pmt-dusk',
            'password' => bcrypt('password'),
        ]);

        $distribusi = DistribusiPmt::first();

        $this->browse(function (Browser $browser) use ($kader, $distribusi): void {
            $browser->visit(route('login'))
                ->type('#username', $kader->username)
                ->type('#password', 'password')
                ->press('Masuk ke Sistem')
                ->visit(route('pmt.distribusi.index'))
                ->assertSee('Daftar Riwayat Distribusi PMT')
                ->assertSee('Catat Distribusi PMT')
                ->click('#btn-catat-distribusi')
                ->assertSee('Identifikasi Balita Penerima via Scan QR')
                ->assertSee('Tanda Tangan Digital Penerima untuk BAST PDF');

            if ($distribusi) {
                $urlPdf = route('pmt.distribusi.bast-pdf', $distribusi);
                $browser->visit(route('pmt.distribusi.show', $distribusi))
                    ->assertSee('Berita Acara Serah Terima PMT')
                    ->assertAttribute('#btn-bast-pdf', 'href', $urlPdf)
                    ->assertAttribute('#btn-bast-pdf', 'target', '_blank');
            }
        });
    }
}
