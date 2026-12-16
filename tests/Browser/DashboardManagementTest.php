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

    /**
     * SCRUM-195 [KF-54]: Memastikan tombol Ekspor PDF di Dashboard dan header sinkron dengan periode aktif.
     */
    public function test_admin_can_view_pdf_export_links_matching_selected_period(): void
    {
        $admin = $this->activeUserForRole('Admin / Kepala Puskesmas');

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/dashboard')
                ->assertPresent('#btnExportDashboardPdf')
                ->assertSeeIn('#btnExportDashboardPdf', 'Ekspor PDF')
                ->click('#btnHeaderExport')
                ->waitFor('#headerExportDropdown', 5)
                ->assertVisible('#linkHeaderExportPdf')
                ->assertSeeIn('#linkHeaderExportPdf', 'Laporan Dashboard (PDF)');

            $secondOptionValue = $browser->script(
                'return document.querySelectorAll("#periode option")[1]?.value ?? null;'
            )[0];

            if ($secondOptionValue) {
                $browser->select('#periode', $secondOptionValue)
                    ->waitUntil('window.location.search.includes("periode=")', 5)
                    ->assertAttributeContains('#btnExportDashboardPdf', 'href', "periode={$secondOptionValue}")
                    ->click('#btnHeaderExport')
                    ->waitFor('#headerExportDropdown', 5)
                    ->assertAttributeContains('#linkHeaderExportPdf', 'href', "periode={$secondOptionValue}");
            }
        });
    }

    /**
     * SCRUM-198 [KF-55]: Memastikan tombol Ekspor Excel di Dashboard dan header sinkron dengan periode aktif.
     */
    public function test_admin_can_view_excel_export_links_matching_selected_period(): void
    {
        $admin = $this->activeUserForRole('Admin / Kepala Puskesmas');

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                ->visit('/dashboard')
                ->assertPresent('#btnExportDashboardExcel')
                ->assertSeeIn('#btnExportDashboardExcel', 'Ekspor Excel')
                ->click('#btnHeaderExport')
                ->waitFor('#headerExportDropdown', 5)
                ->assertVisible('#linkHeaderExportExcel')
                ->assertSeeIn('#linkHeaderExportExcel', 'Laporan Dashboard (Excel)');

            $secondOptionValue = $browser->script(
                'return document.querySelectorAll("#periode option")[1]?.value ?? null;'
            )[0];

            if ($secondOptionValue) {
                $browser->select('#periode', $secondOptionValue)
                    ->waitUntil('window.location.search.includes("periode=")', 5)
                    ->assertAttributeContains('#btnExportDashboardExcel', 'href', "periode={$secondOptionValue}")
                    ->click('#btnHeaderExport')
                    ->waitFor('#headerExportDropdown', 5)
                    ->assertAttributeContains('#linkHeaderExportExcel', 'href', "periode={$secondOptionValue}");
            }
        });
    }
}
