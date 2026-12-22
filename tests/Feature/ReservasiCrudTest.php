<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\JadwalPosyandu;
use App\Models\OrangTua;
use App\Models\Permission;
use App\Models\Reservasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservasiCrudTest extends TestCase
{
    use RefreshDatabase;

    protected Role $wargaRole;
    protected Role $kaderRole;
    protected Role $adminRole;
    protected User $wargaUser;
    protected OrangTua $orangTua;
    protected Balita $balita;
    protected User $kaderUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->wargaRole = Role::firstOrCreate(['name_role' => 'Warga / Orang Tua'], ['description' => 'Warga']);
        $this->kaderRole = Role::firstOrCreate(['name_role' => 'Kader Posyandu'], ['description' => 'Kader']);
        $this->adminRole = Role::firstOrCreate(['name_role' => 'Admin / Kepala Puskesmas'], ['description' => 'Admin']);

        // Seed permission reservasi untuk Warga
        Permission::firstOrCreate([
            'role_id' => $this->wargaRole->id,
            'module_name' => 'reservasi',
        ], [
            'name' => 'Reservasi',
            'can_view' => true,
            'can_create' => true,
            'can_edit' => true,
            'can_delete' => true,
        ]);

        $this->wargaUser = User::factory()->create(['role_id' => $this->wargaRole->id]);
        $this->orangTua = OrangTua::factory()->create(['user_id' => $this->wargaUser->id]);
        $this->balita = Balita::factory()->create(['orang_tua_id' => $this->orangTua->id]);

        $this->kaderUser = User::factory()->create(['role_id' => $this->kaderRole->id]);
    }

    public function test_unauthenticated_cannot_access_reservasi(): void
    {
        $this->get(route('reservasi.index'))->assertRedirect(route('login'));
        $this->post(route('reservasi.store'), [])->assertRedirect(route('login'));
    }

    public function test_warga_can_open_reservation_form_from_schedule_detail_with_schedule_selected(): void
    {
        $jadwal = JadwalPosyandu::factory()->create([
            'date' => now()->addDays(3)->toDateString(),
            'status' => 'aktif',
            'kuota_jadwal' => 5,
        ]);
        $createUrl = route('reservasi.create', ['jadwal_id' => $jadwal->id]);

        $this->actingAs($this->wargaUser)
            ->get(route('jadwal.show', $jadwal))
            ->assertOk()
            ->assertSee($createUrl)
            ->assertSee('Reservasi jadwal ini');

        $this->get($createUrl)
            ->assertOk()
            ->assertSee('value="'.$jadwal->id.'" checked', false);

        $this->actingAs($this->kaderUser)
            ->get(route('jadwal.show', $jadwal))
            ->assertOk()
            ->assertDontSee('Reservasi jadwal ini');
    }

    public function test_full_schedule_does_not_offer_reservation_button_to_warga(): void
    {
        $jadwal = JadwalPosyandu::factory()->create([
            'date' => now()->addDays(3)->toDateString(),
            'status' => 'aktif',
            'kuota_jadwal' => 1,
        ]);
        Reservasi::factory()->create(['jadwal_id' => $jadwal->id]);

        $this->actingAs($this->wargaUser)
            ->get(route('jadwal.show', $jadwal))
            ->assertOk()
            ->assertSee('Kuota penuh')
            ->assertDontSee('Reservasi jadwal ini');
    }

    public function test_warga_sees_only_own_reservations(): void
    {
        $jadwal = JadwalPosyandu::factory()->create(['status' => 'aktif']);

        // Reservasi milik warga ini
        $myReservasi = Reservasi::factory()->create([
            'jadwal_id' => $jadwal->id,
            'orang_tua_id' => $this->orangTua->id,
            'balita_id' => $this->balita->id,
        ]);

        // Reservasi milik orang tua lain
        $otherOrangTua = OrangTua::factory()->create();
        $otherBalita = Balita::factory()->create(['orang_tua_id' => $otherOrangTua->id]);
        $otherReservasi = Reservasi::factory()->create([
            'jadwal_id' => $jadwal->id,
            'orang_tua_id' => $otherOrangTua->id,
            'balita_id' => $otherBalita->id,
        ]);

        $response = $this->actingAs($this->wargaUser)->get(route('reservasi.index'));

        $response->assertStatus(200);
        $response->assertSee($this->balita->name);
        $response->assertDontSee($otherBalita->name);
    }

    public function test_reservation_list_hides_completed_by_default_but_can_filter_history(): void
    {
        $jadwal = JadwalPosyandu::factory()->create();
        $selesai = Balita::factory()->create(['orang_tua_id' => $this->orangTua->id, 'name' => 'Balita Selesai KF-39']);
        $aktif = Balita::factory()->create(['orang_tua_id' => $this->orangTua->id, 'name' => 'Balita Aktif KF-39']);

        Reservasi::factory()->selesai()->create([
            'jadwal_id' => $jadwal->id,
            'orang_tua_id' => $this->orangTua->id,
            'balita_id' => $selesai->id,
        ]);
        Reservasi::factory()->create([
            'jadwal_id' => $jadwal->id,
            'orang_tua_id' => $this->orangTua->id,
            'balita_id' => $aktif->id,
        ]);

        $this->actingAs($this->wargaUser)->get(route('reservasi.index'))
            ->assertOk()
            ->assertSee('Balita Aktif KF-39')
            ->assertDontSee('Balita Selesai KF-39');

        $this->get(route('reservasi.index', ['status' => 'selesai']))
            ->assertOk()
            ->assertSee('Balita Selesai KF-39')
            ->assertDontSee('Balita Aktif KF-39');
    }

    public function test_kader_can_filter_reservations_by_status_and_search(): void
    {
        $jadwal = JadwalPosyandu::factory()->create();
        $this->balita->update(['name' => 'Balita Target Filter']);
        $matchingReservation = Reservasi::factory()->menunggu()->create([
            'jadwal_id' => $jadwal->id,
            'orang_tua_id' => $this->orangTua->id,
            'balita_id' => $this->balita->id,
        ]);
        $cancelled = Reservasi::factory()->dibatalkan()->create([
            'jadwal_id' => $jadwal->id,
            'orang_tua_id' => $this->orangTua->id,
            'balita_id' => $this->balita->id,
        ]);
        $other = Reservasi::factory()->menunggu()->create(['jadwal_id' => $jadwal->id]);

        $url = route('reservasi.index', ['jadwal_id' => $jadwal->id, 'status' => 'menunggu', 'search' => 'Target Filter']);

        $this->actingAs($this->kaderUser)->get($url)
            ->assertOk()
            ->assertSee('onchange="this.form.requestSubmit()"', false)
            ->assertSee('value="menunggu" selected', false)
            ->assertSee(route('reservasi.show', $matchingReservation))
            ->assertDontSee(route('reservasi.show', $cancelled))
            ->assertDontSee(route('reservasi.show', $other));

        $this->getJson($url)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchingReservation->id);
    }

    public function test_cancelling_from_filtered_list_returns_to_the_same_filters(): void
    {
        $reservasi = Reservasi::factory()->menunggu()->create([
            'orang_tua_id' => $this->orangTua->id,
            'balita_id' => $this->balita->id,
        ]);
        $filters = ['jadwal_id' => $reservasi->jadwal_id, 'status' => 'menunggu', 'search' => $this->balita->name];
        $url = route('reservasi.index', $filters);
        $cancelUrl = route('reservasi.cancel', ['reservasi' => $reservasi] + $filters);

        $this->actingAs($this->wargaUser)->get($url)->assertOk()->assertSee($cancelUrl);
        $this->patch($cancelUrl)->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Tidak ada reservasi yang cocok dengan filter.');
    }

    public function test_warga_can_create_reservation_for_own_balita(): void
    {
        $jadwal = JadwalPosyandu::factory()->create([
            'date' => now()->addDays(3)->toDateString(),
            'kuota_jadwal' => 15,
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($this->wargaUser)
            ->postJson(route('reservasi.store'), [
                'jadwal_id' => $jadwal->id,
                'balita_id' => $this->balita->id,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.balita_id', $this->balita->id)
            ->assertJsonPath('data.jadwal_id', $jadwal->id);

        $this->assertDatabaseHas('reservasi', [
            'jadwal_id' => $jadwal->id,
            'balita_id' => $this->balita->id,
            'orang_tua_id' => $this->orangTua->id,
            'status' => 'dikonfirmasi',
        ]);
    }

    public function test_warga_cannot_reserve_for_other_family_balita(): void
    {
        $jadwal = JadwalPosyandu::factory()->create([
            'date' => now()->addDays(3)->toDateString(),
            'kuota_jadwal' => 15,
            'status' => 'aktif',
        ]);

        $otherOrangTua = OrangTua::factory()->create();
        $otherBalita = Balita::factory()->create(['orang_tua_id' => $otherOrangTua->id]);

        $response = $this->actingAs($this->wargaUser)
            ->postJson(route('reservasi.store'), [
                'jadwal_id' => $jadwal->id,
                'balita_id' => $otherBalita->id,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['balita_id']);
    }

    public function test_reservation_rejected_when_quota_full(): void
    {
        $jadwal = JadwalPosyandu::factory()->create([
            'date' => now()->addDays(3)->toDateString(),
            'kuota_jadwal' => 1,
            'status' => 'aktif',
        ]);

        // Isi kuota sampai habis
        Reservasi::factory()->create([
            'jadwal_id' => $jadwal->id,
            'status' => 'dikonfirmasi',
        ]);

        $response = $this->actingAs($this->wargaUser)
            ->postJson(route('reservasi.store'), [
                'jadwal_id' => $jadwal->id,
                'balita_id' => $this->balita->id,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['jadwal_id']);
    }

    public function test_warga_can_reschedule_before_deadline(): void
    {
        $jadwalAwal = JadwalPosyandu::factory()->create([
            'date' => now()->addDays(4)->toDateString(),
            'status' => 'aktif',
        ]);
        $jadwalBaru = JadwalPosyandu::factory()->create([
            'date' => now()->addDays(6)->toDateString(),
            'status' => 'aktif',
        ]);

        $reservasi = Reservasi::factory()->create([
            'jadwal_id' => $jadwalAwal->id,
            'orang_tua_id' => $this->orangTua->id,
            'balita_id' => $this->balita->id,
            'status' => 'dikonfirmasi',
            'batas_reschedule' => now()->addDays(3),
        ]);

        $response = $this->actingAs($this->wargaUser)
            ->patchJson(route('reservasi.reschedule', $reservasi), [
                'new_jadwal_id' => $jadwalBaru->id,
            ]);

        $response->assertStatus(200);
        $this->assertSame($jadwalBaru->id, $reservasi->fresh()->jadwal_id);
    }

    public function test_warga_cannot_reschedule_after_deadline(): void
    {
        $jadwalAwal = JadwalPosyandu::factory()->create(['status' => 'aktif']);
        $jadwalBaru = JadwalPosyandu::factory()->create([
            'date' => now()->addDays(5)->toDateString(),
            'status' => 'aktif',
        ]);

        $reservasi = Reservasi::factory()->expiredReschedule()->create([
            'jadwal_id' => $jadwalAwal->id,
            'orang_tua_id' => $this->orangTua->id,
            'balita_id' => $this->balita->id,
            'status' => 'dikonfirmasi',
        ]);

        $response = $this->actingAs($this->wargaUser)
            ->patchJson(route('reservasi.reschedule', $reservasi), [
                'new_jadwal_id' => $jadwalBaru->id,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['batas_reschedule']);
    }

    public function test_warga_can_cancel_reservation(): void
    {
        $reservasi = Reservasi::factory()->create([
            'orang_tua_id' => $this->orangTua->id,
            'balita_id' => $this->balita->id,
            'status' => 'dikonfirmasi',
        ]);

        $response = $this->actingAs($this->wargaUser)
            ->patchJson(route('reservasi.cancel', $reservasi));

        $response->assertStatus(200);
        $this->assertSame('dibatalkan', $reservasi->fresh()->status);
    }
}
