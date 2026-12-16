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

class PencegahanDuplikasiVitaminTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_duplikat_vitamin_a_menampilkan_kartu_dan_mengarahkan_ke_catatan_asli(): void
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
        $nakes = User::factory()->create(['role_id' => $role->id]);
        $orangTua = OrangTua::factory()->create(['name' => 'Orang Tua Duplikasi Dusk']);
        $hariIni = CarbonImmutable::now();
        $tanggalUji = $hariIni->startOfMonth();
        $bulanDiizinkan = config('vitamin.aturan.Vitamin A.bulan_pemberian', []);
        while (! in_array($tanggalUji->month, $bulanDiizinkan, true) || ! $tanggalUji->lt($hariIni->subDay())) {
            $tanggalUji = $tanggalUji->subMonthNoOverflow()->startOfMonth();
        }

        $balita = Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'name' => 'Balita Duplikasi Dusk',
            'birth_date' => $tanggalUji->subMonthsNoOverflow(8)->toDateString(),
        ]);
        $tanggal = $tanggalUji->toDateString();
        $tanggalLabel = $tanggalUji->locale('id')->isoFormat('D MMM YYYY');
        if ($tanggalUji->month === 8) {
            $tanggalLabel = str_replace('Agt', 'Agu', $tanggalLabel);
        }

        $this->browse(function (Browser $browser) use ($nakes, $balita, $tanggal, $tanggalLabel): void {
            $browser->loginAs($nakes)
                ->visit(route('vitamin.create'))
                ->select('balita_id', (string) $balita->id)
                ->select('jenis_vit', 'Vitamin A')
                ->click('[data-dosis="100.000 IU (kapsul biru)"]');
            $this->aturTanggal($browser, $tanggal);
            $browser->press('Simpan')
                ->assertSee('Detail Pemberian Vitamin & Suplemen')
                ->visit(route('vitamin.create'))
                ->select('balita_id', (string) $balita->id)
                ->select('jenis_vit', 'Vitamin A')
                ->click('[data-dosis="100.000 IU (kapsul biru)"]');
            $this->aturTanggal($browser, $tanggal);

            $browser->press('Simpan')
                ->assertSee('Balita ini sudah memiliki catatan Vitamin A')
                ->assertSee('Catatan yang sudah ada')
                ->assertSee($tanggalLabel)
                ->assertSee('Ubah catatan itu')
                ->resize(360, 900)
                ->screenshot('pencegahan-duplikasi-vitamin-360')
                ->resize(1440, 900)
                ->screenshot('pencegahan-duplikasi-vitamin-1440')
                ->clickLink('Ubah catatan itu')
                ->assertSee('Ubah Pencatatan Vitamin & Suplemen')
                ->assertInputValue('date', $tanggal);
        });
    }

    private function aturTanggal(Browser $browser, string $tanggal): void
    {
        $browser->script("document.querySelector('#date').value = '{$tanggal}'; document.querySelector('#date').dispatchEvent(new Event('input', { bubbles: true })); document.querySelector('#date').dispatchEvent(new Event('change', { bubbles: true }));");
    }
}
