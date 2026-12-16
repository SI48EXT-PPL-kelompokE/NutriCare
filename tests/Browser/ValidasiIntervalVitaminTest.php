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

class ValidasiIntervalVitaminTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_peringatan_bulan_tidak_sesuai_dan_simpan_berhasil_setelah_diperbaiki(): void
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

        $hariIni = CarbonImmutable::now();
        $tahunAturan = $hariIni->year;
        $tanggalMaret = CarbonImmutable::create($tahunAturan, 3, 1);
        if (! $tanggalMaret->lt($hariIni->subDay())) {
            $tahunAturan--;
            $tanggalMaret = CarbonImmutable::create($tahunAturan, 3, 1);
        }
        $tanggalFebruari = CarbonImmutable::create($tahunAturan, 2, 1);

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
        $nakes = User::factory()->create(['role_id' => $role->id]);
        $orangTua = OrangTua::factory()->create(['name' => 'Orang Tua Interval Dusk']);
        $balita = Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'name' => 'Balita Interval Dusk',
            'birth_date' => $tanggalFebruari->subMonthsNoOverflow(8)->toDateString(),
        ]);
        $tanggalMaretTeks = $tanggalMaret->toDateString();
        $tanggalFebruariTeks = $tanggalFebruari->toDateString();

        $this->browse(function (Browser $browser) use ($nakes, $balita, $tanggalMaretTeks, $tanggalFebruariTeks): void {
            $browser->loginAs($nakes)
                ->visit(route('vitamin.index'))
                ->clickLink('Tambah Pencatatan')
                ->select('balita_id', (string) $balita->id)
                ->select('jenis_vit', 'Vitamin A')
                ->click('[data-dosis="100.000 IU (kapsul biru)"]');

            $this->aturTanggal($browser, $tanggalMaretTeks);
            $browser->assertSee('Perhatian: tanggal ini tidak sesuai aturan dan akan ditolak saat disimpan.')
                ->press('Simpan')
                ->assertSee('Vitamin A hanya dapat dicatat pada bulan Februari atau Agustus (Bulan Vitamin A).');

            foreach ([360, 768, 1440] as $lebar) {
                $browser->resize($lebar, 900)
                    ->screenshot("validasi-interval-vitamin-{$lebar}");
            }

            $this->aturTanggal($browser, $tanggalFebruariTeks);
            $browser->press('Simpan')
                ->assertSee('Detail Pemberian Vitamin & Suplemen')
                ->assertSee('Balita Interval Dusk')
                ->visit(route('vitamin.index'))
                ->assertSee('Balita Interval Dusk');
        });
    }

    private function aturTanggal(Browser $browser, string $tanggal): void
    {
        $browser->script("document.querySelector('#date').value = '{$tanggal}'; document.querySelector('#date').dispatchEvent(new Event('input', { bubbles: true })); document.querySelector('#date').dispatchEvent(new Event('change', { bubbles: true }));");
    }
}
