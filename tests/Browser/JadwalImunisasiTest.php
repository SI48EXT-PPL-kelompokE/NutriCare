<?php

namespace Tests\Browser;

use App\Models\Balita;
use App\Models\Imunisasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class JadwalImunisasiTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_nakes_mencatat_imunisasi_dari_jadwal_balita(): void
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

        $role = Role::create(['name_role' => 'Nakes / Bidan']);
        $role->permissions()->create([
            'name' => 'Imunisasi',
            'module_name' => 'imunisasi',
            'can_view' => true,
            'can_create' => true,
            'can_edit' => true,
            'can_delete' => false,
        ]);
        $role->permissions()->create([
            'name' => 'Balita',
            'module_name' => 'balita',
            'can_view' => true,
            'can_create' => false,
            'can_edit' => false,
            'can_delete' => false,
        ]);
        $nakes = User::factory()->create([
            'role_id' => $role->id,
            'email' => 'jadwal-imunisasi-dusk@example.test',
            'username' => 'jadwal-imunisasi-dusk',
            'password' => bcrypt('password'),
        ]);
        $balita = Balita::factory()->create([
            'name' => 'Balita Jadwal Dusk',
            'birth_date' => now()->subMonths(2)->subDays(10)->toDateString(),
        ]);
        Imunisasi::factory()->create([
            'balita_id' => $balita->id,
            'user_id' => $nakes->id,
            'jenis_vaksin' => 'Hepatitis B (HB-0)',
            'tanggal' => $balita->birth_date,
        ]);

        $urlJadwal = route('balita.jadwal-imunisasi', $balita);

        $this->browse(function (Browser $browser) use ($nakes, $balita, $urlJadwal): void {
            $browser->visit(route('login'))
                ->type('username', $nakes->username)
                ->type('password', 'password')
                ->press('Masuk ke Sistem')
                ->visit($urlJadwal)
                ->assertSee('Sudah diberikan')
                ->assertSee('Waktunya diberikan')
                ->resize(360, 900)
                ->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth', true)
                ->screenshot('jadwal-imunisasi-360')
                ->resize(768, 1024)
                ->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth', true)
                ->screenshot('jadwal-imunisasi-768')
                ->resize(1440, 1000)
                ->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth', true)
                ->screenshot('jadwal-imunisasi-1440')
                ->clickLink('Catat')
                ->assertSelected('jenis_vaksin', 'BCG')
                ->assertSelected('balita_id', (string) $balita->id)
                ->press('Simpan');

            $browser->visit($urlJadwal)
                ->assertPathIs('/balita/'.$balita->id.'/jadwal-imunisasi')
                ->assertSee('Jadwal Imunisasi')
                ->assertSee('Sudah diberikan');
        });
    }

    public function test_tautan_kartu_pdf_tersedia_dari_jadwal_detail_dan_daftar_balita(): void
    {
        if (! file_exists(base_path('vendor/laravel/dusk/bin/chromedriver-win.exe'))) {
            $this->markTestSkipped('ChromeDriver tidak tersedia. Jalankan: php artisan dusk:chrome-driver');
        }

        $role = Role::firstOrCreate(['name_role' => 'Nakes / Bidan']);
        $role->permissions()->updateOrCreate([
            'module_name' => 'imunisasi',
        ], [
            'name' => 'Imunisasi',
            'can_view' => true,
        ]);
        $role->permissions()->updateOrCreate([
            'module_name' => 'balita',
        ], [
            'name' => 'Balita',
            'can_view' => true,
        ]);
        $nakes = User::factory()->create([
            'role_id' => $role->id,
            'email' => 'kartu-imunisasi-dusk@example.test',
            'username' => 'kartu-imunisasi-dusk',
            'password' => bcrypt('password'),
        ]);
        $balita = Balita::factory()->create([
            'name' => 'Balita Kartu PDF Dusk',
            'birth_date' => now()->subMonths(4)->toDateString(),
            'qr_code' => 'NC-DUSK123456',
        ]);
        $urlKartu = route('balita.kartu-imunisasi', $balita);

        $this->browse(function (Browser $browser) use ($nakes, $balita, $urlKartu): void {
            $browser->visit(route('login'))
                ->type('#username', $nakes->username)
                ->type('#password', 'password')
                ->press('Masuk ke Sistem')
                ->visit(route('balita.jadwal-imunisasi', $balita))
                ->assertAttribute('#kartu-imunisasi-pdf', 'href', $urlKartu)
                ->visit(route('kependudukan.balita.show', $balita))
                ->assertAttribute('#kartu-imunisasi-pdf', 'href', $urlKartu)
                ->visit(route('kependudukan.balita.index'))
                ->assertAttribute("#kartu-imunisasi-pdf-{$balita->id}", 'href', $urlKartu);
        });
    }
}
