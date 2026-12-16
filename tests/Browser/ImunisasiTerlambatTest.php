<?php

namespace Tests\Browser;

use App\Models\Balita;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ImunisasiTerlambatTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_nakes_mencatat_dosis_terlambat_dari_jadwal(): void
    {
        $driver = base_path('vendor/laravel/dusk/bin/chromedriver-win.exe');
        if (! file_exists($driver)) {
            $this->markTestSkipped('ChromeDriver tidak tersedia. Jalankan: php artisan dusk:chrome-driver');
        }

        if (! $this->chromeTersedia()) {
            $this->markTestSkipped('Google Chrome tidak tersedia pada komputer ini.');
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
            'email' => 'imunisasi-terlambat-dusk@example.test',
            'username' => 'imunisasi-terlambat-dusk',
            'password' => bcrypt('password'),
        ]);
        $balita = Balita::factory()->create([
            'name' => 'Balita Terlambat Dusk',
            'birth_date' => '2025-01-01',
        ]);
        $urlJadwal = route('balita.jadwal-imunisasi', $balita);

        $this->browse(function (Browser $browser) use ($nakes, $balita, $urlJadwal): void {
            $browser->visit(route('login'))
                ->type('username', $nakes->username)
                ->type('password', 'password')
                ->press('Masuk ke Sistem')
                ->visit($urlJadwal)
                ->assertSeeIn('tr[data-kode-dosis="bcg"]', 'Terlambat')
                ->click('tr[data-kode-dosis="bcg"] a[href*="jenis_vaksin=bcg"]')
                ->assertSelected('jenis_vaksin', 'BCG')
                ->assertSelected('balita_id', (string) $balita->id)
                ->press('Simpan')
                ->visit($urlJadwal)
                ->assertSeeIn('tr[data-kode-dosis="bcg"]', 'Sudah diberikan')
                ->assertDontSeeIn('tr[data-kode-dosis="bcg"]', 'Terlambat');
        });
    }

    private function chromeTersedia(): bool
    {
        $localAppData = getenv('LOCALAPPDATA') ?: '';
        $paths = [
            getenv('CHROME_BIN') ?: '',
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            $localAppData.'\\Google\\Chrome\\Application\\chrome.exe',
        ];

        foreach ($paths as $path) {
            if ($path !== '' && file_exists($path)) {
                return true;
            }
        }

        return false;
    }
}
