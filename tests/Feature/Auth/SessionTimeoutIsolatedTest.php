<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SessionTimeoutIsolatedTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (! isset(RefreshDatabaseState::$inMemoryConnections['sqlite'])) {
            RefreshDatabaseState::$migrated = false;
        }
    }

    public function createApplication()
    {
        $app = parent::createApplication();

        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.url', null);
        $app['config']->set('database.connections.sqlite.database', ':memory:');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'database']);
    }

    /**
     * Skenario 1 (KF-02): POST /logout menghapus record sesi, meregenerasi token, dan menolak GET /logout.
     */
    public function test_post_logout_destroys_session_record_and_rejects_get_method(): void
    {
        $user = $this->loginAs('Kader Posyandu', 'balita');
        $oldSessionId = session()->getId();
        $oldToken = session()->token();

        $this->get(route('logout'))->assertMethodNotAllowed();

        $this->forgetSession($oldSessionId);
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertNotSame($oldToken, session()->token());
        $this->assertDatabaseMissing('sessions', ['id' => $oldSessionId]);

        $this->forgetSession($oldSessionId);
        $this->get(route('kependudukan.balita.index'))->assertRedirect(route('login'));
        $this->assertModelExists($user);
    }

    /**
     * Skenario 2 (KF-02): Aktivitas pada menit ke-29 memperpanjang sesi,
     * sedangkan idle tepat 30 menit otomatis mengakhiri sesi dan meminta login ulang.
     */
    public function test_activity_at_29_minutes_renews_session_and_30_idle_minutes_expires_it(): void
    {
        $user = $this->loginAs('Nakes / Bidan', 'kms');
        $sessionId = session()->getId();

        $this->travel(29)->minutes();
        $this->forgetSession($sessionId);
        $this->get(route('kms.index'))->assertOk();
        $this->assertAuthenticatedAs($user);

        $this->travel(30)->minutes();
        $this->forgetSession($sessionId);
        $this->get(route('kms.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sesi Anda telah berakhir. Silakan masuk kembali.');
    }

    /**
     * Skenario 3 (KF-02): Sesi API kedaluwarsa setelah 31 menit mengembalikan JSON 401.
     */
    public function test_expired_api_session_returns_json_401_for_read_and_write(): void
    {
        $this->loginAs('Kader Posyandu', 'balita');
        $sessionId = session()->getId();

        $this->forgetSession($sessionId);
        $this->get(route('balita.index'))->assertOk();

        $this->travel(31)->minutes();

        $this->forgetSession($sessionId);
        $this->get(route('balita.index'))->assertUnauthorized()->assertJsonStructure(['message']);

        $this->forgetSession($sessionId);
        $this->post(route('balita.store'), [])->assertUnauthorized()->assertJsonStructure(['message']);
        $this->assertGuest();
    }

    /**
     * Skenario 4 (KF-02): Akun yang dinonaktifkan di tengah sesi otomatis dikeluarkan.
     */
    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = $this->loginAs('Kader Posyandu', 'balita');
        $sessionId = session()->getId();

        $user->update(['active_status' => false]);

        $this->forgetSession($sessionId);
        $this->get(route('kependudukan.balita.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sesi Anda telah berakhir. Silakan masuk kembali.');
    }

    private function loginAs(string $roleName, string $module): User
    {
        $user = $this->userWithPermissions($roleName, [$module => ['can_view']]);
        $plainPassword = Str::random(20);
        $user->update(['password' => $plainPassword]);

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => $plainPassword,
        ])->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(DB::table('sessions')->where('id', session()->getId())->exists());

        return $user;
    }

    private function forgetSession(string $sessionId): void
    {
        auth()->forgetGuards();
        session()->driver()->flush();
        $this->withCookie(config('session.cookie'), $sessionId);
    }
}
