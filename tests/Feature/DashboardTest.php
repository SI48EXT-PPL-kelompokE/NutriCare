<?php

namespace Tests\Feature;

use App\Enums\StatusGizi;
use App\Models\Balita;
use App\Models\BarangPmt;
use App\Models\JadwalPosyandu;
use App\Models\KomposisiPaketPmt;
use App\Models\OrangTua;
use App\Models\PaketPmt;
use App\Models\PengukuranKms;
use App\Models\Presensi;
use App\Models\Role;
use App\Models\StokGudang;
use App\Models\SuratRujukan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use DatabaseTransactions;

    private function adminUser(): User
    {
        return $this->userWithPermissions(Role::ADMIN, [
            'dashboard' => ['can_view'],
        ]);
    }

    private function adminReportUser(): User
    {
        return $this->userWithPermissions(Role::ADMIN, [
            'dashboard' => ['can_view'],
            'laporan' => ['can_view', 'can_create'],
        ]);
    }

    private function residentUser(): User
    {
        $role = Role::firstOrCreate(['name_role' => Role::RESIDENT]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    /**
     * SCRUM-194: Memastikan tamu yang belum login diarahkan ke halaman login.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    /**
     * SCRUM-194: Memastikan warga tanpa izin dashboard ditolak dengan status 403.
     */
    public function test_unauthorized_resident_cannot_access_dashboard(): void
    {
        $resident = $this->residentUser();

        $this->actingAs($resident)
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    /**
     * SCRUM-194: Memastikan KPI, Chart.js JSON, dan stok PMT dihitung dari pengukuran terbaru per balita.
     */
    public function test_admin_can_view_dashboard_with_real_kpi_and_chart_payload(): void
    {
        $admin = $this->adminUser();
        $baselineBalita = Balita::count();

        $orangTua = OrangTua::factory()->create([
            'name' => 'Ibu Rina Test',
            'alamat' => 'Posyandu Anggrek Test',
        ]);

        $balitaStunting = Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'name' => 'Balita Uji Kritis',
            'birth_date' => now()->subMonths(18),
        ]);

        $balitaNormal = Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'name' => 'Balita Uji Normal',
            'birth_date' => now()->subMonths(24),
        ]);

        $currentMonth = now()->startOfMonth();

        // Balita yang sama diukur dua kali: status lama Gizi Kurang lalu membaik? Tidak, memburuk jadi Stunting -> tetap terhitung 1 kasus terbaru.
        PengukuranKms::factory()->create([
            'balita_id' => $balitaStunting->id,
            'user_id' => $admin->id,
            'date' => $currentMonth->copy()->addDays(1),
            'status_gizi' => StatusGizi::GIZI_KURANG->value,
        ]);
        PengukuranKms::factory()->create([
            'balita_id' => $balitaStunting->id,
            'user_id' => $admin->id,
            'date' => $currentMonth->copy()->addDays(2),
            'status_gizi' => StatusGizi::STUNTING->value,
        ]);
        PengukuranKms::factory()->create([
            'balita_id' => $balitaNormal->id,
            'user_id' => $admin->id,
            'date' => $currentMonth->copy()->addDays(2),
            'status_gizi' => StatusGizi::NORMAL->value,
        ]);

        $jadwal = JadwalPosyandu::factory()->create([
            'user_id' => $admin->id,
            'date' => $currentMonth->copy()->addDays(2),
            'location' => 'Posyandu Anggrek Test',
            'status' => 'aktif',
        ]);
        Presensi::create([
            'jadwal_id' => $jadwal->id,
            'balita_id' => $balitaStunting->id,
            'presence_status' => 'hadir',
        ]);
        Presensi::create([
            'jadwal_id' => $jadwal->id,
            'balita_id' => $balitaNormal->id,
            'presence_status' => 'tidak_hadir',
        ]);

        $barang = BarangPmt::create([
            'nama' => 'Biskuit Uji Dashboard ' . uniqid(),
            'kategori' => 'Biskuit',
            'unit_type' => 'gram',
            'min_batas_stok' => 100,
            'energi_kcal' => 400,
            'protein' => 10,
            'lemak' => 12,
            'karbohidrat' => 60,
        ]);
        StokGudang::create([
            'barang_id' => $barang->id,
            'no_batch' => 'BATCH-DASH-' . uniqid(),
            'date_in' => now()->subDays(3),
            'exp_date' => now()->addMonths(6),
            'stock_qty' => 500,
        ]);
        $paket = PaketPmt::create([
            'nama_paket_pmt' => 'Paket Uji Dashboard ' . uniqid(),
            'min_age_target' => 6,
            'max_age_target' => 59,
            'unit_type' => 'porsi',
            'status' => true,
            'total_energi_kcal' => 400,
            'total_protein' => 10,
            'total_lemak' => 12,
            'total_karbohidrat' => 60,
        ]);
        KomposisiPaketPmt::create([
            'paket_id' => $paket->id,
            'barang_id' => $barang->id,
            'jumlah' => 100,
            'unit_type' => 'gram',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard', ['periode' => $currentMonth->format('Y-m')]));

        $response->assertOk();
        $response->assertSee('Dashboard');
        $response->assertSee('Balita Terdaftar');
        $response->assertSee('Balita Uji Kritis');
        $response->assertSee('Posyandu Anggrek Test');
        $response->assertSee('id="trendGiziChart"', false);
        $response->assertSee('id="distribusiGiziChart"', false);

        $response->assertViewHas('kpi', function (array $kpi) use ($baselineBalita): bool {
            return $kpi['total_balita'] === $baselineBalita + 2
                && $kpi['perhatian_khusus'] >= 1
                && $kpi['stok_pmt_paket'] >= 5
                && $kpi['kehadiran_persen'] >= 0.0;
        });

        $response->assertViewHas('trendChart', function (array $trendChart): bool {
            return count($trendChart['labels']) === 6
                && count($trendChart['datasets']) === 3;
        });

        $response->assertViewHas('distribution', function (array $distribution): bool {
            return $distribution['total'] >= 2
                && count($distribution['items']) === 3;
        });
    }

    /**
     * SCRUM-194: Memastikan filter periode menampilkan snapshot status gizi sesuai bulan historis.
     */
    public function test_period_filter_scopes_dashboard_snapshot_to_selected_month(): void
    {
        $admin = $this->adminUser();
        $twoMonthsAgo = now()->subMonths(2)->startOfMonth();
        $thisMonth = now()->startOfMonth();

        // Pastikan periode 2 bulan lalu selalu tersedia di opsi filter meski DB uji kosong.
        $anchorBalita = Balita::factory()->create(['birth_date' => now()->subMonths(30)]);
        PengukuranKms::factory()->create([
            'balita_id' => $anchorBalita->id,
            'user_id' => $admin->id,
            'date' => $twoMonthsAgo->copy()->addDays(2),
            'status_gizi' => StatusGizi::NORMAL->value,
        ]);

        $baselineOld = $this->actingAs($admin)
            ->get(route('dashboard', ['periode' => $twoMonthsAgo->format('Y-m')]))
            ->viewData('kpi');
        $baselineCurrent = $this->actingAs($admin)
            ->get(route('dashboard', ['periode' => $thisMonth->format('Y-m')]))
            ->viewData('kpi');

        $balita = Balita::factory()->create([
            'name' => 'Balita Lintas Periode',
            'birth_date' => now()->subMonths(20),
        ]);

        // Dua bulan lalu berisiko (Gizi Kurang), bulan ini sudah membaik (Normal).
        PengukuranKms::factory()->create([
            'balita_id' => $balita->id,
            'user_id' => $admin->id,
            'date' => $twoMonthsAgo->copy()->addDays(5),
            'status_gizi' => StatusGizi::GIZI_KURANG->value,
        ]);
        PengukuranKms::factory()->create([
            'balita_id' => $balita->id,
            'user_id' => $admin->id,
            'date' => $thisMonth->copy()->addDays(1),
            'status_gizi' => StatusGizi::NORMAL->value,
        ]);

        $respOld = $this->actingAs($admin)->get(route('dashboard', ['periode' => $twoMonthsAgo->format('Y-m')]));
        $respOld->assertOk();
        $respOld->assertViewHas('selectedPeriod', $twoMonthsAgo->format('Y-m'));
        $respOld->assertSee('Balita Lintas Periode');
        $oldKpi = $respOld->viewData('kpi');
        $this->assertSame($baselineOld['perhatian_khusus'] + 1, $oldKpi['perhatian_khusus']);

        $respCurrent = $this->actingAs($admin)->get(route('dashboard', ['periode' => $thisMonth->format('Y-m')]));
        $respCurrent->assertOk();
        $respCurrent->assertDontSee('Balita Lintas Periode');
        $currentKpi = $respCurrent->viewData('kpi');
        $this->assertSame($baselineCurrent['perhatian_khusus'], $currentKpi['perhatian_khusus']);
    }

    /**
     * SCRUM-194: Memastikan kasus berisiko yang sudah punya SuratRujukan menampilkan link pantau rujukan.
     */
    public function test_followup_table_displays_existing_referral_status_and_action_link(): void
    {
        $admin = $this->adminUser();

        $balita = Balita::factory()->create([
            'name' => 'Balita Sudah Dirujuk',
            'birth_date' => now()->subMonths(15),
        ]);

        PengukuranKms::factory()->create([
            'balita_id' => $balita->id,
            'user_id' => $admin->id,
            'date' => now()->subDays(1),
            'status_gizi' => StatusGizi::GIZI_BURUK->value,
        ]);

        $rujukan = SuratRujukan::create([
            'balita_id' => $balita->id,
            'user_id' => $admin->id,
            'nomor_surat' => 'SR-TEST-' . uniqid(),
            'faskes_tujuan' => 'RSUD Sukajadi',
            'status_follow_up' => 'diproses',
            'alasan' => 'Wasting berat perlu evaluasi dokter spesialis anak.',
            'qr_verification_code' => 'QR-TEST-' . uniqid(),
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Balita Sudah Dirujuk');
        $response->assertSee($rujukan->nomor_surat);
        $response->assertSee('Pantau Rujukan');
        $response->assertSee(route('rujukan.show', $rujukan->id));
    }

    /**
     * SCRUM-195 [KF-54]: Memastikan rute ekspor PDF dashboard terlindungi auth dan izin laporan.
     */
    public function test_dashboard_pdf_export_requires_authentication_and_laporan_permission(): void
    {
        $this->get(route('dashboard.export.pdf'))
            ->assertRedirect(route('login'));

        $this->actingAs($this->residentUser())
            ->get(route('dashboard.export.pdf'))
            ->assertForbidden();

        $dashboardOnlyViewer = $this->userWithPermissions('Viewer Dashboard Tanpa Laporan', [
            'dashboard' => ['can_view'],
        ]);

        $this->actingAs($dashboardOnlyViewer)
            ->get(route('dashboard.export.pdf'))
            ->assertForbidden();
    }

    /**
     * SCRUM-195 [KF-54]: Memastikan admin berizin laporan dapat mengunduh laporan PDF sesuai periode.
     */
    public function test_admin_can_download_dashboard_pdf_for_selected_period(): void
    {
        $admin = $this->adminReportUser();
        $targetMonth = now()->subMonths(2)->startOfMonth();
        $targetPeriod = $targetMonth->format('Y-m');

        $balita = Balita::factory()->create([
            'name' => 'Balita Ekspor PDF',
            'birth_date' => now()->subMonths(18),
        ]);
        PengukuranKms::factory()->create([
            'balita_id' => $balita->id,
            'user_id' => $admin->id,
            'date' => $targetMonth->copy()->addDays(4),
            'status_gizi' => StatusGizi::STUNTING->value,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('dashboard.export.pdf', ['periode' => $targetPeriod]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString("laporan-monitoring-gizi-{$targetPeriod}.pdf", $disposition);
        $this->assertStringStartsWith('%PDF-1.', $response->getContent());
    }

    /**
     * SCRUM-198 [KF-55]: Memastikan rute ekspor Excel dashboard terlindungi auth dan izin laporan.
     */
    public function test_dashboard_excel_export_requires_authentication_and_laporan_permission(): void
    {
        $this->get(route('dashboard.export.excel'))
            ->assertRedirect(route('login'));

        $this->actingAs($this->residentUser())
            ->get(route('dashboard.export.excel'))
            ->assertForbidden();

        $dashboardOnlyViewer = $this->userWithPermissions('Viewer Dashboard Tanpa Laporan', [
            'dashboard' => ['can_view'],
        ]);

        $this->actingAs($dashboardOnlyViewer)
            ->get(route('dashboard.export.excel'))
            ->assertForbidden();
    }

    /**
     * SCRUM-198 [KF-55]: Memastikan admin berizin laporan dapat mengunduh laporan Excel multi-sheet sesuai periode.
     */
    public function test_admin_can_download_dashboard_excel_for_selected_period(): void
    {
        $admin = $this->adminReportUser();
        $targetMonth = now()->subMonths(2)->startOfMonth();
        $targetPeriod = $targetMonth->format('Y-m');

        $balita = Balita::factory()->create([
            'name' => 'Balita Ekspor Excel',
            'birth_date' => now()->subMonths(18),
        ]);
        PengukuranKms::factory()->create([
            'balita_id' => $balita->id,
            'user_id' => $admin->id,
            'date' => $targetMonth->copy()->addDays(4),
            'status_gizi' => StatusGizi::STUNTING->value,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('dashboard.export.excel', ['periode' => $targetPeriod]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString("laporan-monitoring-gizi-{$targetPeriod}.xlsx", $disposition);
    }
}
