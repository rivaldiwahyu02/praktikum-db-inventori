<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ActivateAccountRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AccountActivationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        if (! Schema::hasColumns('pengguna', ['password_hash', 'status_akun'])) {
            return response()->json([
                'message' => 'Autentikasi belum tersedia karena skema akun belum disiapkan.',
            ], 503);
        }

        $credentials = $request->safe()->only(['username', 'password']);
        $credentials['status_akun'] = 'AKTIF';

        if (! Auth::guard('web')->attempt($credentials)) {
            return response()->json(['message' => 'Nama pengguna atau kata sandi tidak valid.'], 401);
        }

        $request->session()->regenerate();

        return response()->json([
            'message' => 'Login berhasil.',
            'user' => $this->publicUser($request->user()),
        ]);
    }

    public function logout(): JsonResponse
    {
        Auth::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return response()->json(['message' => 'Logout berhasil.']);
    }

    public function activate(ActivateAccountRequest $request, AccountActivationService $activation): JsonResponse
    {
        $credentials = $request->safe()->only(['token', 'username', 'password']);

        if (! $activation->activate($credentials['token'], $credentials['username'], $credentials['password'])) {
            return response()->json([
                'message' => 'Tautan aktivasi tidak valid, kedaluwarsa, sudah digunakan, atau tidak cocok dengan username.',
            ], 422);
        }

        return response()->json(['message' => 'Akun berhasil diaktifkan. Silakan login.']);
    }

    public function me(): JsonResponse
    {
        return response()->json(['user' => $this->publicUser(request()->user())]);
    }

    private function publicUser($user): array
    {
        return [
            'id_user' => $user->id_user,
            'nama_lengkap' => $user->nama_lengkap,
            'username' => $user->username,
            'role' => $user->role,
        ];
    }
}
