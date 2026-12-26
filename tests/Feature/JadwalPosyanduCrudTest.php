<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\JadwalPosyandu;
use App\Models\OrangTua;
use App\Models\Presensi;
use App\Models\Reservasi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class JadwalPosyanduCrudTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $kader;
    protected User $warga;
    protected User $nakes;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['name_role' => 'Admin / Kepala Puskesmas']);
        $nakesRole = Role::firstOrCreate(['name_role' => 'Nakes / Bidan']);
        $kaderRole = Role::firstOrCreate(['name_role' => 'Kader Posyandu']);
        $wargaRole = Role::firstOrCreate(['name_role' => 'Warga / Orang Tua']);

        $this->admin = User::firstOrCreate(
            ['username' => 'test_admin_pbi11'],
            [
                'role_id' => $adminRole->id,
                'name' => 'Admin Test PBI 11',
                'email' => 'admin_pbi11@example.com',
                'password' => bcrypt('password'),
                'active_status' => true,
            ]
        );

        $this->nakes = User::firstOrCreate(
            ['username' => 'test_nakes_pbi11'],
            [
                'role_id' => $nakesRole->id,
                'name' => 'Bidan PBI 11',
                'email' => 'nakes_pbi11@example.com',
                'password' => bcrypt('password'),
                'active_status' => true,
            ]
        );

        $this->kader = User::firstOrCreate(
            ['username' => 'test_kader_pbi11'],
            [
                'role_id' => $kaderRole->id,
                'name' => 'Kader Test PBI 11',
                'email' => 'kader_pbi11@example.com',
                'password' => bcrypt('password'),
                'active_status' => true,
            ]
        );

        $this->warga = User::firstOrCreate(
            ['username' => 'test_warga_pbi11'],
            [
                'role_id' => $wargaRole->id,
                'name' => 'Warga Test PBI 11',
                'email' => 'warga_pbi11@example.com',
                'password' => bcrypt('password'),
                'active_status' => true,
            ]
        );
    }

    public function test_warga_cannot_access_create_form(): void
    {
        $response = $this->actingAs($this->warga)->get(route('jadwal.create'));
        $response->assertStatus(403);
    }

    public function test_schedule_list_hides_completed_by_default_but_can_filter_history(): void
    {
        JadwalPosyandu::factory()->create([
            'judul' => 'Agenda Mendatang KF-35',
            'date' => now()->addDays(3)->toDateString(),
            'status' => 'aktif',
        ]);
        JadwalPosyandu::factory()->create([
            'judul' => 'Agenda Selesai KF-35',
            'date' => now()->subDays(3)->toDateString(),
            'status' => 'aktif',
        ]);

        $this->actingAs($this->warga)->get(route('jadwal.index'))
            ->assertOk()
            ->assertSee('Agenda Mendatang KF-35')
            ->assertDontSee('Agenda Selesai KF-35');

        $this->get(route('jadwal.index', ['status' => 'selesai']))
            ->assertOk()
            ->assertSee('Agenda Selesai KF-35')
            ->assertDontSee('Agenda Mendatang KF-35');
    }

    public function test_warga_can_view_schedule_detail_without_participants(): void
    {
        $jadwal = $this->createJadwalWithParticipants();
        $url = route('jadwal.show', $jadwal);

        $this->actingAs($this->warga)->get($url)
            ->assertOk()
            ->assertSee($jadwal->judul)
            ->assertSee('1 reservasi terdaftar')
            ->assertDontSee('Balita Contoh KF-35')
            ->assertDontSee('Wali Contoh KF-35')
            ->assertDontSee('Buka Presensi QR');

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('judul', $jadwal->judul)
            ->assertJsonMissingPath('reservasi')
            ->assertJsonMissingPath('presensi');
    }

    public function test_kader_can_view_participants_on_schedule_detail(): void
    {
        $jadwal = $this->createJadwalWithParticipants();
        $url = route('jadwal.show', $jadwal);

        $this->actingAs($this->kader)->get($url)
            ->assertOk()
            ->assertSee('Balita Contoh KF-35')
            ->assertSee('Wali Contoh KF-35')
            ->assertSee('Buka Presensi QR');

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('reservasi.0.balita.name', 'Balita Contoh KF-35')
            ->assertJsonPath('presensi.0.presence_status', 'hadir')
            ->assertJsonMissingPath('presensi.0.balita.qr_code');
    }

    private function createJadwalWithParticipants(): JadwalPosyandu
    {
        $jadwal = JadwalPosyandu::factory()->create(['user_id' => $this->nakes->id]);
        $wali = OrangTua::factory()->create(['name' => 'Wali Contoh KF-35']);
        $balita = Balita::factory()->create(['orang_tua_id' => $wali->id, 'name' => 'Balita Contoh KF-35']);

        Reservasi::factory()->create(['jadwal_id' => $jadwal->id, 'balita_id' => $balita->id, 'orang_tua_id' => $wali->id]);
        Presensi::factory()->create(['jadwal_id' => $jadwal->id, 'balita_id' => $balita->id]);

        return $jadwal;
    }

    public function test_kader_and_admin_can_access_create_form(): void
    {
        $response = $this->actingAs($this->kader)->get(route('jadwal.create'));
        $response->assertStatus(200);

        $responseAdmin = $this->actingAs($this->admin)->get(route('jadwal.create'));
        $responseAdmin->assertStatus(200);
    }

    public function test_store_creates_schedule_and_redirects(): void
    {
        $payload = [
            'user_id' => $this->nakes->id,
            'judul' => 'Posyandu Cempaka Putih',
            'date' => '2026-11-28',
            'jam_mulai' => '08:30',
            'jam_selesai' => '11:00',
            'location' => 'Balai Warga RT 03',
            'kuota_jadwal' => 35,
        ];

        $response = $this->actingAs($this->kader)->post(route('jadwal.store'), $payload);

        $response->assertRedirect(route('jadwal.index'));
        $this->assertDatabaseHas('jadwal_posyandu', [
            'judul' => 'Posyandu Cempaka Putih',
            'kuota_jadwal' => 35,
            'status' => 'aktif',
        ]);
    }

    public function test_store_via_ajax_returns_json_201(): void
    {
        $payload = [
            'user_id' => $this->nakes->id,
            'judul' => 'Posyandu Kenanga Indah',
            'date' => '2026-11-29',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'location' => 'Pos RW 04',
            'kuota_jadwal' => 25,
        ];

        $response = $this->actingAs($this->admin)
            ->postJson(route('jadwal.store'), $payload);

        $response->assertStatus(201);
        $response->assertJsonPath('data.judul', 'Posyandu Kenanga Indah');
    }

    public function test_store_rejects_conflicting_interval_with_422(): void
    {
        JadwalPosyandu::create([
            'user_id' => $this->nakes->id,
            'judul' => 'Jadwal Sudah Ada',
            'date' => '2026-11-30',
            'hour' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'location' => 'Balai RW 01',
            'kuota_jadwal' => 30,
            'status' => 'aktif',
        ]);

        $payload = [
            'user_id' => $this->nakes->id,
            'judul' => 'Jadwal Bentrok',
            'date' => '2026-11-30',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'location' => 'Balai RW 02',
            'kuota_jadwal' => 20,
        ];

        $response = $this->actingAs($this->kader)
            ->postJson(route('jadwal.store'), $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['jam_mulai']);
    }

    public function test_store_allows_adjacent_interval_with_minute_format(): void
    {
        $tanggal = now()->addWeek()->toDateString();

        JadwalPosyandu::create([
            'user_id' => $this->nakes->id,
            'judul' => 'Sesi Pagi',
            'date' => $tanggal,
            'hour' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'location' => 'Balai RW 01',
            'kuota_jadwal' => 30,
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($this->kader)->postJson(route('jadwal.store'), [
            'user_id' => $this->nakes->id,
            'judul' => 'Sesi Siang',
            'date' => $tanggal,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'location' => 'Balai RW 02',
            'kuota_jadwal' => 20,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('jadwal_posyandu', [
            'user_id' => $this->nakes->id,
            'judul' => 'Sesi Siang',
        ]);
    }

    public function test_update_quota_counts_confirmed_reservations_but_excludes_cancelled_ones(): void
    {
        $jadwal = JadwalPosyandu::factory()->create([
            'user_id' => $this->nakes->id,
            'date' => now()->addWeek()->toDateString(),
            'kuota_jadwal' => 4,
        ]);

        Reservasi::factory()->count(2)->create([
            'jadwal_id' => $jadwal->id,
            'status' => 'dikonfirmasi',
        ]);
        Reservasi::factory()->dibatalkan()->create(['jadwal_id' => $jadwal->id]);

        $this->actingAs($this->kader)
            ->putJson(route('jadwal.update', $jadwal), ['kuota_jadwal' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kuota_jadwal']);

        $this->assertSame(4, $jadwal->fresh()->kuota_jadwal);

        $this->actingAs($this->kader)
            ->putJson(route('jadwal.update', $jadwal), ['kuota_jadwal' => 2])
            ->assertOk();

        $this->assertSame(2, $jadwal->fresh()->kuota_jadwal);
    }

    public function test_update_quota_rejects_two_reservations_plus_one_walk_in(): void
    {
        $jadwal = JadwalPosyandu::factory()->create([
            'user_id' => $this->nakes->id,
            'date' => now()->addWeek()->toDateString(),
            'kuota_jadwal' => 30,
        ]);
        $reservasi = Reservasi::factory()->count(2)->create([
            'jadwal_id' => $jadwal->id,
            'status' => 'selesai',
        ]);

        foreach ($reservasi as $peserta) {
            Presensi::factory()->create([
                'jadwal_id' => $jadwal->id,
                'balita_id' => $peserta->balita_id,
                'presence_status' => 'hadir',
            ]);
        }
        Presensi::factory()->create(['jadwal_id' => $jadwal->id, 'presence_status' => 'hadir']);

        $this->actingAs($this->kader)
            ->putJson(route('jadwal.update', $jadwal), ['kuota_jadwal' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kuota_jadwal']);

        $this->assertSame(30, $jadwal->fresh()->kuota_jadwal);

        $this->actingAs($this->kader)
            ->putJson(route('jadwal.update', $jadwal), ['kuota_jadwal' => 3])
            ->assertOk();

        $this->assertSame(3, $jadwal->fresh()->kuota_jadwal);
    }

    public function test_calendar_feed_endpoint_returns_json_events(): void
    {
        JadwalPosyandu::create([
            'user_id' => $this->nakes->id,
            'judul' => 'Jadwal Kalender Feed',
            'date' => '2026-11-15',
            'hour' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'location' => 'Balai RW 01',
            'kuota_jadwal' => 30,
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($this->warga)->getJson(route('jadwal.feed', [
            'start' => '2026-11-01',
            'end' => '2026-11-30',
        ]));

        $response->assertStatus(200);
        $response->assertJsonFragment(['title' => 'Jadwal Kalender Feed']);
    }

    public function test_cancel_endpoint_cancels_schedule(): void
    {
        $jadwal = JadwalPosyandu::create([
            'user_id' => $this->nakes->id,
            'judul' => 'Jadwal Mau Dibatalkan',
            'date' => '2026-11-16',
            'hour' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'location' => 'Balai RW 01',
            'kuota_jadwal' => 30,
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($this->kader)
            ->patch(route('jadwal.cancel', $jadwal));

        $response->assertRedirect(route('jadwal.index'));
        $this->assertEquals('dibatalkan', $jadwal->fresh()->status);
    }
}

