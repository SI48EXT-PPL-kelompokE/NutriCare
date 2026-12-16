<?php

namespace Tests\Browser;

use App\Models\Balita;
use App\Models\OrangTua;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PemberianVitaminTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_alur_lengkap_crud_pemberian_vitamin_dan_pilihan_cepat(): void
    {
        $chromePaths = [
            'C:/Program Files/Google/Chrome/Application/chrome.exe',
            'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
        ];
        $chromeTersedia = collect($chromePaths)->contains(fn (string $path): bool => file_exists($path));
        $driverTersedia = file_exists(base_path('vendor/laravel/dusk/bin/chromedriver-win.exe'))
            && @fsockopen('127.0.0.1', 9515, $errorNumber, $errorMessage, 0.2) !== false;

        if (! $chromeTersedia || ! $driverTersedia) {
            $this->markTestSkipped('Chrome atau server ChromeDriver tidak tersedia untuk Laravel Dusk.');
        }

        $role = Role::firstOrCreate(['name_role' => 'Nakes / Bidan']);
        $role->permissions()->updateOrCreate(
            ['module_name' => 'vitamin'],
            [
                'name' => 'Vitamin',
                'can_view' => true,
                'can_create' => true,
                'can_edit' => true,
                'can_delete' => true,
            ]
        );
        $nakes = User::factory()->create([
            'role_id' => $role->id,
            'username' => 'vitamin-dusk',
            'password' => bcrypt('password'),
        ]);
        $orangTua = OrangTua::factory()->create(['name' => 'Orang Tua Dusk']);
        $hariIni = CarbonImmutable::now();
        $tanggalUji = $hariIni->startOfMonth();
        $bulanDiizinkan = config('vitamin.aturan.Vitamin A.bulan_pemberian', []);
        while (! in_array($tanggalUji->month, $bulanDiizinkan, true) || ! $tanggalUji->lt($hariIni->subDay())) {
            $tanggalUji = $tanggalUji->subMonthNoOverflow()->startOfMonth();
        }
        $balita = Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'name' => 'Balita Vitamin Dusk',
            'birth_date' => $tanggalUji->subMonthsNoOverflow(8)->toDateString(),
        ]);

        $tanggal = $tanggalUji->format('Y-m-d');
        $periode = ($tanggalUji->month === 8 ? 'Agu' : 'Feb').' '.$tanggalUji->year;

        $this->browse(function (Browser $browser) use ($nakes, $balita, $tanggal, $periode): void {
            $browser->loginAs($nakes)
                ->visit(route('vitamin.index'))
                ->assertSee('Pemberian Vitamin & Suplemen')
                ->clickLink('Tambah Pencatatan')
                ->select('balita_id', (string) $balita->id)
                ->select('jenis_vit', 'Vitamin A')
                ->click('[data-dosis="100.000 IU (kapsul biru)"]')
                ->assertInputValue('dosis', '100.000 IU (kapsul biru)');

            $browser->script("document.querySelector('#date').value = '{$tanggal}'; document.querySelector('#date').dispatchEvent(new Event('input', { bubbles: true })); document.querySelector('#date').dispatchEvent(new Event('change', { bubbles: true }));");

            $browser->assertSee($periode)
                ->press('Simpan')
                ->assertSee('Detail Pemberian Vitamin & Suplemen')
                ->visit(route('vitamin.index'))
                ->assertSee('Balita Vitamin Dusk')
                ->clickLink('Lihat')
                ->clickLink('Ubah')
                ->type('dosis', 'Dosis diperbarui')
                ->press('Simpan')
                ->assertSee('Dosis diperbarui')
                ->click('button[type="button"][onclick*="hapus-vitamin"]')
                ->assertVisible('#hapus-vitamin')
                ->click('#hapus-vitamin button[type="submit"]')
                ->assertSee('Belum ada catatan vitamin dan suplemen');
        });
    }
}
