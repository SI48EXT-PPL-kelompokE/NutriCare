<?php

namespace Tests\Unit;

use App\Models\Balita;
use App\Models\JadwalPosyandu;
use App\Models\OrangTua;
use App\Models\Presensi;
use App\Models\Reservasi;
use App\Models\Role;
use App\Models\User;
use App\Services\PresensiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PresensiServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PresensiService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(PresensiService::class);

        // Pastikan role dasar ada
        Role::firstOrCreate(['name_role' => 'Kader Posyandu'], ['description' => 'Kader']);
        Role::firstOrCreate(['name_role' => 'Admin / Kepala Puskesmas'], ['description' => 'Admin']);
        Role::firstOrCreate(['name_role' => 'Warga / Orang Tua'], ['description' => 'Warga']);
    }

    private function jadwalSaatPresensiDibuka(): JadwalPosyandu
    {
        $this->travelTo(now()->startOfDay()->setTime(9, 0));

        return JadwalPosyandu::factory()->create([
            'date' => now()->toDateString(),
            'hour' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'status' => 'aktif',
        ]);
    }

    public function test_check_in_valid_qr_creates_presensi(): void
    {
        $jadwal = $this->jadwalSaatPresensiDibuka();
        $orangTua = OrangTua::factory()->create();
        $balita = Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'qr_code' => 'NC-VALID001',
        ]);

        $result = $this->service->checkInViaQr($jadwal->id, 'NC-VALID001');

        $this->assertSame('success', $result['status']);
        $this->assertTrue($result['is_new']);
        $this->assertDatabaseHas('presensi', [
            'jadwal_id' => $jadwal->id,
            'balita_id' => $balita->id,
            'presence_status' => 'hadir',
        ]);
    }

    public function test_check_in_invalid_qr_throws_validation_exception(): void
    {
        $jadwal = $this->jadwalSaatPresensiDibuka();

        $this->expectException(ValidationException::class);
        $this->service->checkInViaQr($jadwal->id, 'NC-NONEXISTENT');
    }

    public function test_check_in_cancelled_jadwal_throws_validation_exception(): void
    {
        $jadwal = JadwalPosyandu::factory()->dibatalkan()->create();
        $balita = Balita::factory()->create(['qr_code' => 'NC-VALID002']);

        $this->expectException(ValidationException::class);
        $this->service->checkInViaQr($jadwal->id, 'NC-VALID002');
    }

    public function test_check_in_duplicate_returns_idempotent_response_without_creating_new_row(): void
    {
        $jadwal = $this->jadwalSaatPresensiDibuka();
        $balita = Balita::factory()->create(['qr_code' => 'NC-VALID003']);

        // First check-in
        $res1 = $this->service->checkInViaQr($jadwal->id, 'NC-VALID003');
        $this->assertTrue($res1['is_new']);

        // Second check-in (repeated scan)
        $res2 = $this->service->checkInViaQr($jadwal->id, 'NC-VALID003');
        $this->assertSame('already_checked_in', $res2['status']);
        $this->assertFalse($res2['is_new']);

        // Verify only 1 row exists
        $this->assertSame(1, Presensi::where('jadwal_id', $jadwal->id)->where('balita_id', $balita->id)->count());
    }

    public function test_check_in_marks_active_reservation_as_selesai(): void
    {
        $jadwal = $this->jadwalSaatPresensiDibuka();
        $orangTua = OrangTua::factory()->create();
        $balita = Balita::factory()->create([
            'orang_tua_id' => $orangTua->id,
            'qr_code' => 'NC-VALID004',
        ]);

        $reservasi = Reservasi::factory()->create([
            'jadwal_id' => $jadwal->id,
            'orang_tua_id' => $orangTua->id,
            'balita_id' => $balita->id,
            'status' => 'dikonfirmasi',
        ]);

        $this->service->checkInViaQr($jadwal->id, 'NC-VALID004');

        $this->assertSame('selesai', $reservasi->fresh()->status);
    }

    public function test_check_in_follows_thirty_minute_opening_and_session_end(): void
    {
        $jadwal = $this->jadwalSaatPresensiDibuka();
        $firstBalita = Balita::factory()->create(['qr_code' => 'NC-WINDOW001']);
        $lastBalita = Balita::factory()->create(['qr_code' => 'NC-WINDOW002']);

        $this->travelTo($jadwal->starts_at->copy()->subMinutes(30)->subSecond());
        try {
            $this->service->checkInViaQr($jadwal->id, $firstBalita->qr_code);
            $this->fail('Check-in sebelum jendela presensi seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('jadwal_id', $exception->errors());
        }
        $this->assertDatabaseMissing('presensi', ['jadwal_id' => $jadwal->id, 'balita_id' => $firstBalita->id]);

        $this->travelTo($jadwal->starts_at->copy()->subMinutes(30));
        $this->assertSame('success', $this->service->checkInViaQr($jadwal->id, $firstBalita->qr_code)['status']);

        $this->travelTo($jadwal->ends_at);
        $this->assertSame('success', $this->service->checkInViaQr($jadwal->id, $lastBalita->qr_code)['status']);

        $this->travelTo($jadwal->ends_at->copy()->addSecond());
        try {
            $this->service->checkInViaQr($jadwal->id, $firstBalita->qr_code);
            $this->fail('Check-in setelah sesi berakhir seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('jadwal_id', $exception->errors());
        }
        $this->assertSame(2, Presensi::where('jadwal_id', $jadwal->id)->count());
    }

    public function test_update_status_presensi(): void
    {
        $presensi = Presensi::factory()->create(['presence_status' => 'hadir']);

        $updated = $this->service->updateStatus($presensi, 'tidak_hadir');

        $this->assertSame('tidak_hadir', $updated->presence_status);
        $this->assertDatabaseHas('presensi', [
            'id' => $presensi->id,
            'presence_status' => 'tidak_hadir',
        ]);
    }

    public function test_delete_presensi(): void
    {
        $presensi = Presensi::factory()->create();

        $result = $this->service->deletePresensi($presensi);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('presensi', ['id' => $presensi->id]);
    }

    public function test_rekap_presensi_calculation(): void
    {
        $jadwal = JadwalPosyandu::factory()->create(['kuota_jadwal' => 30]);
        $reservasi = Reservasi::factory()->count(10)->create(['jadwal_id' => $jadwal->id, 'status' => 'dikonfirmasi']);
        foreach ($reservasi->take(5) as $peserta) {
            Presensi::factory()->create([
                'jadwal_id' => $jadwal->id,
                'balita_id' => $peserta->balita_id,
                'presence_status' => 'hadir',
            ]);
        }
        Presensi::factory()->count(2)->create(['jadwal_id' => $jadwal->id, 'presence_status' => 'tidak_hadir']);

        $rekap = $this->service->getRekapPresensi($jadwal->id);

        $this->assertSame(5, $rekap['hadir']);
        $this->assertSame(2, $rekap['tidak_hadir']);
        $this->assertSame(7, $rekap['total_presensi']);
        $this->assertSame(10, $rekap['total_reservasi']);
        $this->assertSame(0, $rekap['hadir_tanpa_reservasi']);
        $this->assertSame(30, $rekap['kuota']);
        $this->assertEquals(50.0, $rekap['persentase_kehadiran']);
    }

    public function test_rekap_separates_reservation_attendance_from_walk_in(): void
    {
        $jadwal = JadwalPosyandu::factory()->create(['kuota_jadwal' => 20]);
        $reservasi = Reservasi::factory()->create(['jadwal_id' => $jadwal->id, 'status' => 'dikonfirmasi']);
        $datangLangsung = Balita::factory()->create();

        Presensi::factory()->create([
            'jadwal_id' => $jadwal->id,
            'balita_id' => $reservasi->balita_id,
            'presence_status' => 'hadir',
        ]);
        Presensi::factory()->create([
            'jadwal_id' => $jadwal->id,
            'balita_id' => $datangLangsung->id,
            'presence_status' => 'hadir',
        ]);

        $rekap = $this->service->getRekapPresensi($jadwal->id);

        $this->assertSame(2, $rekap['hadir']);
        $this->assertSame(1, $rekap['hadir_tanpa_reservasi']);
        $this->assertSame(1, $rekap['total_reservasi']);
        $this->assertEquals(100.0, $rekap['persentase_kehadiran']);
    }

    public function test_rekap_attendance_rate_ignores_walk_in_participants(): void
    {
        $jadwal = JadwalPosyandu::factory()->create(['kuota_jadwal' => 20]);
        $reservasi = Reservasi::factory()->count(2)->create([
            'jadwal_id' => $jadwal->id,
            'status' => 'dikonfirmasi',
        ]);
        $walkIn = Balita::factory()->create();

        Presensi::factory()->create([
            'jadwal_id' => $jadwal->id,
            'balita_id' => $reservasi[0]->balita_id,
            'presence_status' => 'hadir',
        ]);
        Presensi::factory()->create([
            'jadwal_id' => $jadwal->id,
            'balita_id' => $reservasi[1]->balita_id,
            'presence_status' => 'hadir',
        ]);
        Presensi::factory()->create([
            'jadwal_id' => $jadwal->id,
            'balita_id' => $walkIn->id,
            'presence_status' => 'hadir',
        ]);

        $rekap = $this->service->getRekapPresensi($jadwal->id);

        $this->assertSame(3, $rekap['hadir']);
        $this->assertSame(1, $rekap['hadir_tanpa_reservasi']);
        $this->assertSame(2, $rekap['total_reservasi']);
        $this->assertSame(100.0, $rekap['persentase_kehadiran']);
    }

    public function test_rekap_without_reservations_has_no_reservation_attendance_rate(): void
    {
        $jadwal = JadwalPosyandu::factory()->create(['kuota_jadwal' => 20]);
        Presensi::factory()->create(['jadwal_id' => $jadwal->id, 'presence_status' => 'hadir']);

        $rekap = $this->service->getRekapPresensi($jadwal->id);

        $this->assertSame(1, $rekap['hadir']);
        $this->assertSame(1, $rekap['hadir_tanpa_reservasi']);
        $this->assertSame(0, $rekap['total_reservasi']);
        $this->assertNull($rekap['persentase_kehadiran']);
    }
}
