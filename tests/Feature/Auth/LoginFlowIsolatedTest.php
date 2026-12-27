<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginFlowIsolatedTest extends TestCase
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

    /**
     * Skenario 1 (KF-01): Tamu dapat membuka halaman login dengan header no-store.
     */
    public function test_guest_can_view_login_page_with_no_store_header(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('Masuk ke Akun')
            ->assertSee('name="username"', false)
            ->assertSee('type="password"', false)
            ->assertSee('name="_token"', false);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    /**
     * Skenario 2 (KF-01): Validasi username & password wajib diisi dalam bahasa Indonesia.
     */
    public function test_login_validates_required_username_and_password_in_indonesian(): void
    {
        $this->post(route('login.store'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'username' => 'Username wajib diisi.',
                'password' => 'Password wajib diisi.',
            ]);
        $this->assertGuest();

        $this->post(route('login.store'), ['username' => 'petugas.uji'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['password' => 'Password wajib diisi.']);
        $this->assertGuest();

        $this->post(route('login.store'), ['password' => Str::random(16)])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username' => 'Username wajib diisi.']);
        $this->assertGuest();
    }

    /**
     * Skenario 3 (KF-01): Password diverifikasi dengan bcrypt, sesi diregenerasi,
     * last_login tercatat, dan pengguna diarahkan ke halaman sesuai role.
     */
    #[DataProvider('roleRedirectProvider')]
    public function test_login_verifies_bcrypt_hash_regenerates_session_and_redirects_by_role(
        string $roleName,
        string $module,
        string $expectedRoute,
    ): void {
        $user = $this->userWithPermissions($roleName, [$module => ['can_view']]);
        $plainPassword = Str::random(20);
        $user->update(['password' => $plainPassword, 'last_login' => null]);

        $hashed = $user->fresh()->password;
        $this->assertNotSame($plainPassword, $hashed);
        $this->assertSame('bcrypt', Hash::info($hashed)['algoName']);
        $this->assertTrue(Hash::check($plainPassword, $hashed));

        $this->get(route('login'))->assertOk();
        $oldSessionId = session()->getId();
        $oldCsrfToken = session()->token();

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => $plainPassword,
        ])->assertRedirect(route($expectedRoute));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertNotSame($oldCsrfToken, session()->token());
        $this->assertNotNull($user->fresh()->last_login);
    }

    public static function roleRedirectProvider(): array
    {
        return [
            [Role::ADMIN, 'paket_pmt', 'pmt.paket.index'],
            ['Nakes / Bidan', 'kms', 'kms.index'],
            ['Kader Posyandu', 'balita', 'kependudukan.balita.index'],
            [Role::RESIDENT, 'artikel', 'edukasi.artikel.index'],
        ];
    }

    /**
     * Skenario 4 (KF-01): Kredensial salah dan akun nonaktif ditolak dengan pesan generik
     * tanpa mem-flash password ke session.
     */
    public function test_login_rejects_wrong_credentials_and_inactive_user_without_flashing_password(): void
    {
        $user = $this->userWithPermissions('Kader Posyandu', ['balita' => ['can_view']]);
        $plainPassword = Str::random(20);
        $user->update(['password' => $plainPassword]);

        foreach ([
            [$user->username . '-salah', $plainPassword],
            [$user->username, 'password-salah'],
        ] as [$username, $password]) {
            $this->from(route('login'))
                ->post(route('login.store'), compact('username', 'password'))
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors(['login' => 'Username atau password salah.'])
                ->assertSessionMissing('_old_input.password');
            $this->assertGuest();
        }

        $user->update(['active_status' => false]);
        $this->from(route('login'))
            ->post(route('login.store'), [
                'username' => $user->username,
                'password' => $plainPassword,
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['login' => 'Username atau password salah.'])
            ->assertSessionMissing('_old_input.password');
        $this->assertGuest();
    }

    /**
     * Skenario 5 (KF-01): Rate limiter memblokir percobaan ke-6 dengan 429
     * dan membuka kembali akses setelah 1 menit.
     */
    public function test_login_rate_limiter_blocks_after_five_failed_attempts_and_recovers_after_one_minute(): void
    {
        $user = $this->userWithPermissions('Kader Posyandu', ['balita' => ['can_view']]);
        $plainPassword = Str::random(20);
        $user->update(['password' => $plainPassword]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('login.store'), [
                'username' => $user->username,
                'password' => 'salah-' . $attempt,
            ])->assertUnprocessable();
        }

        $validPayload = [
            'username' => $user->username,
            'password' => $plainPassword,
        ];

        $this->postJson(route('login.store'), $validPayload)->assertTooManyRequests();
        $this->assertGuest();

        $this->travel(61)->seconds();

        $this->post(route('login.store'), $validPayload)
            ->assertRedirect(route('kependudukan.balita.index'));
        $this->assertAuthenticatedAs($user);
    }
}
