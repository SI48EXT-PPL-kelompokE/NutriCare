<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class DashboardManagementTest extends DuskTestCase
{
    /**
     * SCRUM-194 [KF-53]: Menguji navigasi admin ke Dashboard KPI melalui sidebar serta render kanvas Chart.js.
     */
    public function test_admin_can_open_dashboard_and_view_rendered_kpi_and_charts(): void
    {
        $admin = $this->activeUserForRole('Admin / Kepala Puskesmas');

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/edukasi/artikel')
                ->assertSee('Dashboard')
                ->clickLink('Dashboard')
                ->assertPathIs('/dashboard')
                ->assertSee('Puskesmas Kecamatan Sukajadi')
                ->assertSee('Balita Terdaftar')
                ->assertSee('Perlu Perhatian Khusus')
                ->assertSee('Kehadiran Posyandu')
                ->assertSee('Ketersediaan Stok PMT')
                ->assertSee('Tren Status Gizi Balita (6 Bulan Terakhir)')
                ->assertSee('Distribusi Status Gizi')
                ->assertSee('Kasus Perlu Tindak Lanjut')
                ->assertPresent('#trendGiziChart')
                ->assertPresent('#distribusiGiziChart')
                ->waitUntil(
                    'document.getElementById("trendGiziChart").height > 0 && document.getElementById("distribusiGiziChart").height > 0',
                    5
                );
        });
    }

    /**
     * SCRUM-194 [KF-53]: Menguji perubahan filter dropdown periode pada halaman Dashboard.
     */
    public function test_admin_can_filter_dashboard_by_period_dropdown(): void
    {
        $admin = $this->activeUserForRole('Admin / Kepala Puskesmas');

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/dashboard')
                ->assertPresent('#periode');

            $secondOptionValue = $browser->script(
                'return document.querySelectorAll("#periode option")[1]?.value ?? null;'
            )[0];

            if ($secondOptionValue) {
                $browser->select('#periode', $secondOptionValue)
                    ->waitUntil('window.location.search.includes("periode=")', 5)
                    ->assertQueryStringHas('periode', $secondOptionValue)
                    ->assertPresent('#trendGiziChart')
                    ->assertPresent('#distribusiGiziChart');
            }
        });
    }
}
