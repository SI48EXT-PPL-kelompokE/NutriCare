<?php

namespace Tests\Browser;

use App\Models\Balita;
use App\Models\Role;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class KartuImunisasiTest extends DuskTestCase
{
    public function test_tombol_kartu_pdf_tersedia_pada_jadwal_dan_membuka_tab_baru(): void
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

        $role = Role::firstOrCreate(['name_role' => 'Nakes / Bidan']);
        $role->permissions()->updateOrCreate([
            'module_name' => 'imunisasi',
        ], [
            'name' => 'Imunisasi',
            'can_view' => true,
        ]);
        $nakes = User::factory()->create([
            'role_id' => $role->id,
            'email' => 'kartu-pdf-dusk@example.test',
            'username' => 'kartu-pdf-dusk',
            'password' => bcrypt('password'),
        ]);
        $balita = Balita::factory()->create([
            'name' => 'Balita Tanpa Riwayat Dusk',
            'birth_date' => now()->subMonths(4)->toDateString(),
        ]);
        $url = route('balita.kartu-imunisasi', $balita);

        $this->browse(function (Browser $browser) use ($nakes, $balita, $url): void {
            $browser->visit(route('login'))
                ->type('#username', $nakes->username)
                ->type('#password', 'password')
                ->press('Masuk ke Sistem')
                ->visit(route('balita.jadwal-imunisasi', $balita))
                ->assertSee('Cetak Kartu PDF')
                ->assertSee('Riwayat masih kosong')
                ->assertAttribute('#kartu-imunisasi-pdf', 'href', $url)
                ->assertAttribute('#kartu-imunisasi-pdf', 'target', '_blank');
        });
    }
}
