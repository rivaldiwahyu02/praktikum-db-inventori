<?php

namespace App\Services;

use App\Exceptions\AuthenticationSchemaUnavailable;
use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AccountActivationService
{
    public function assertSchemaReady(): void
    {
        if (! Schema::hasColumns('pengguna', [
            'password_hash',
            'status_akun',
            'activation_token_hash',
            'activation_expires_at',
        ])) {
            throw new AuthenticationSchemaUnavailable();
        }
    }

    public function issueForUsername(string $username, int $expiresInMinutes = 60): string
    {
        $this->assertSchemaReady();

        if ($expiresInMinutes < 5 || $expiresInMinutes > 1440) {
            throw new \InvalidArgumentException('Masa berlaku harus antara 5 dan 1440 menit.');
        }

        return DB::transaction(function () use ($username, $expiresInMinutes): string {
            $user = Pengguna::query()
                ->where('username', $username)
                ->lockForUpdate()
                ->firstOrFail();

            if ($user->status_akun !== 'PENDING' || $user->password_hash !== null) {
                throw new \DomainException('Kredensial hanya dapat diterbitkan untuk akun pending tanpa password.');
            }

            $token = Str::random(64);
            $user->activation_token_hash = hash('sha256', $token);
            $user->activation_expires_at = now()->addMinutes($expiresInMinutes);
            $user->save();

            Log::notice('Account activation token issued.', ['user_id' => $user->getKey()]);

            return $token;
        });
    }

    public function activate(string $token, string $username, string $password): bool
    {
        $this->assertSchemaReady();

        return DB::transaction(function () use ($token, $username, $password): bool {
            $user = Pengguna::query()
                ->where('activation_token_hash', hash('sha256', $token))
                ->where('username', $username)
                ->lockForUpdate()
                ->first();

            if (! $user
                || $user->status_akun !== 'PENDING'
                || $user->password_hash !== null
                || ! $user->activation_expires_at
                || now()->greaterThan($user->activation_expires_at)) {
                return false;
            }

            $user->password_hash = Hash::make($password);
            $user->status_akun = 'AKTIF';
            $user->activation_token_hash = null;
            $user->activation_expires_at = null;
            $user->save();

            Log::notice('Account activated.', ['user_id' => $user->getKey()]);

            return true;
        });
    }
}
