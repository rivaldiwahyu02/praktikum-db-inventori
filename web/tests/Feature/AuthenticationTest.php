<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    public function test_pending_account_can_be_activated_once_and_then_log_in_and_log_out(): void
    {
        $userId = $this->createUser('alice');

        $exitCode = Artisan::call('accounts:issue-activation', ['username' => 'alice']);
        $output = Artisan::output();
        $this->assertSame(0, $exitCode, $output);
        preg_match('/[A-Za-z0-9]{64}/', $output, $matches);
        $this->assertNotEmpty($matches[0] ?? null, 'The CLI must display one activation link.');

        $token = $matches[0];
        $this->assertStringContainsString('/activate#token='.$token.'&username=alice', $output);
        $storedHash = DB::table('pengguna')->where('id_user', $userId)->value('activation_token_hash');
        $this->assertSame(hash('sha256', $token), $storedHash);
        $this->assertNotSame($token, $storedHash);

        $this->postJson('/api/auth/activate', [
            'token' => $token,
            'username' => 'alice',
            'password' => 'abc',
            'password_confirmation' => 'abc',
        ])->assertOk();

        $user = DB::table('pengguna')->where('id_user', $userId)->first();
        $this->assertSame('AKTIF', $user->status_akun);
        $this->assertTrue(Hash::check('abc', $user->password_hash));
        $this->assertNull($user->activation_token_hash);

        $oldSessionId = $this->app['session']->driver()->getId();
        $this->postJson('/api/auth/login', [
            'username' => 'alice',
            'password' => 'abc',
        ])->assertOk()->assertJsonPath('user.username', 'alice');
        $this->assertNotSame($oldSessionId, $this->app['session']->driver()->getId());

        $this->postJson('/api/auth/logout')->assertOk();
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_activation_token_is_single_use_and_expired_tokens_are_rejected(): void
    {
        $this->createUser('bob');
        $token = app(\App\Services\AccountActivationService::class)->issueForUsername('bob');

        $payload = [
            'token' => $token,
            'username' => 'bob',
            'password' => 'Long-Enough-Pass-982!',
            'password_confirmation' => 'Long-Enough-Pass-982!',
        ];

        $this->postJson('/api/auth/activate', $payload)->assertOk();
        $this->postJson('/api/auth/activate', $payload)->assertUnprocessable();

        $this->createUser('expired');
        $expiredToken = app(\App\Services\AccountActivationService::class)->issueForUsername('expired');
        DB::table('pengguna')->where('username', 'expired')->update([
            'activation_expires_at' => now()->subMinute(),
        ]);

        $this->postJson('/api/auth/activate', [
            'token' => $expiredToken,
            'username' => 'expired',
            'password' => 'Another-Long-Pass-982!',
            'password_confirmation' => 'Another-Long-Pass-982!',
        ])->assertUnprocessable();
    }

    public function test_invalid_and_pending_credentials_receive_a_generic_authentication_error(): void
    {
        $this->createUser('pending');

        $this->postJson('/api/auth/login', [
            'username' => 'pending',
            'password' => 'Any-Password-987!',
        ])->assertUnauthorized()->assertExactJson([
            'message' => 'Nama pengguna atau kata sandi tidak valid.',
        ]);
    }

    public function test_login_fails_closed_when_active_schema_lacks_authentication_columns(): void
    {
        Schema::drop('pengguna');
        Schema::create('pengguna', function (Blueprint $table): void {
            $table->increments('id_user');
            $table->string('nama_lengkap', 100);
            $table->string('username', 50)->unique();
            $table->string('role', 20)->default('PETUGAS');
        });

        $this->postJson('/api/auth/login', [
            'username' => 'nobody',
            'password' => 'Any-Password-987!',
        ])->assertServiceUnavailable()->assertJsonPath(
            'message',
            'Autentikasi belum tersedia karena skema akun belum disiapkan.',
        );
    }

    public function test_session_configuration_uses_secure_cookie_defaults(): void
    {
        $this->assertTrue(config('session.encrypt'));
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }

    public function test_username_and_password_minimum_lengths_and_confirmation_are_enforced(): void
    {
        $this->postJson('/api/auth/login', ['username' => 'ab', 'password' => 'abc'])
            ->assertUnprocessable()->assertJsonValidationErrors(['username']);
        $this->postJson('/api/auth/login', ['username' => 'abc', 'password' => 'ab'])
            ->assertUnprocessable()->assertJsonValidationErrors(['password']);
        $this->postJson('/api/auth/login', ['username' => 'abc', 'password' => 'abc'])
            ->assertUnauthorized();

        $this->createUser('abc');
        $activation = app(\App\Services\AccountActivationService::class);
        $issued = $activation->issueForUsername('abc');

        $this->postJson('/api/auth/activate', [
            'token' => $issued, 'username' => 'ab', 'password' => 'abc', 'password_confirmation' => 'abc',
        ])->assertUnprocessable()->assertJsonValidationErrors(['username']);
        $this->postJson('/api/auth/activate', [
            'token' => $issued, 'username' => 'abc', 'password' => 'ab', 'password_confirmation' => 'ab',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);
        $this->postJson('/api/auth/activate', [
            'token' => $issued, 'username' => 'abc', 'password' => 'abc', 'password_confirmation' => 'xyz',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);
        $this->postJson('/api/auth/activate', [
            'token' => 'short', 'username' => 'abc', 'password' => 'abc', 'password_confirmation' => 'abc',
        ])->assertUnprocessable()->assertJsonValidationErrors(['token']);
        $this->postJson('/api/auth/activate', [
            'username' => 'abc', 'password' => 'abc', 'password_confirmation' => 'abc',
        ])->assertUnprocessable()->assertJsonValidationErrors(['token']);
        $this->postJson('/api/auth/activate', [
            'token' => $issued, 'username' => 'xyz', 'password' => 'abc', 'password_confirmation' => 'abc',
        ])->assertUnprocessable()->assertJsonPath(
            'message',
            'Tautan aktivasi tidak valid, kedaluwarsa, sudah digunakan, atau tidak cocok dengan username.',
        );
        $this->assertDatabaseHas('pengguna', ['username' => 'abc', 'status_akun' => 'PENDING']);
        $this->postJson('/api/auth/activate', [
            'token' => $issued, 'username' => 'abc', 'password' => 'abc', 'password_confirmation' => 'abc',
        ])->assertOk();
    }

    public function test_activation_page_does_not_ask_user_to_enter_the_secret(): void
    {
        $this->get('/activate')->assertOk()
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertDontSee('name="token"', false)
            ->assertDontSee('Token aktivasi')
            ->assertSee('minlength="3"', false);
    }

    public function test_activation_link_page_is_available_while_another_account_is_authenticated(): void
    {
        DB::table('pengguna')->insert([
            'nama_lengkap' => 'Active User', 'username' => 'active-user', 'role' => 'ADMIN',
            'password_hash' => Hash::make('Active-Password-123!'), 'status_akun' => 'AKTIF',
        ]);
        $this->postJson('/api/auth/login', [
            'username' => 'active-user', 'password' => 'Active-Password-123!',
        ])->assertOk();

        $this->get('/activate')->assertOk()
            ->assertSee('name="username"', false)
            ->assertDontSee('name="token"', false);
    }

    private function createUser(string $username, string $role = 'PETUGAS'): int
    {
        return DB::table('pengguna')->insertGetId([
            'nama_lengkap' => ucfirst($username),
            'username' => $username,
            'role' => $role,
            'password_hash' => null,
            'status_akun' => 'PENDING',
        ], 'id_user');
    }
}
