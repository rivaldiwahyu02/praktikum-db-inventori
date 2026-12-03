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
        $this->assertNotEmpty($matches[0] ?? null, 'The CLI must display one activation token.');

        $token = $matches[0];
        $storedHash = DB::table('pengguna')->where('id_user', $userId)->value('activation_token_hash');
        $this->assertSame(hash('sha256', $token), $storedHash);
        $this->assertNotSame($token, $storedHash);

        $this->postJson('/api/auth/activate', [
            'token' => $token,
            'password' => 'Correct-Horse-812!',
            'password_confirmation' => 'Correct-Horse-812!',
        ])->assertOk();

        $user = DB::table('pengguna')->where('id_user', $userId)->first();
        $this->assertSame('AKTIF', $user->status_akun);
        $this->assertTrue(Hash::check('Correct-Horse-812!', $user->password_hash));
        $this->assertNull($user->activation_token_hash);

        $oldSessionId = $this->app['session']->driver()->getId();
        $this->postJson('/api/auth/login', [
            'username' => 'alice',
            'password' => 'Correct-Horse-812!',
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
