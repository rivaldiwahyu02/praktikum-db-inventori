<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $status = $user instanceof Pengguna && Schema::hasColumn('pengguna', 'status_akun')
            ? Pengguna::query()->whereKey($user->getKey())->value('status_akun')
            : null;

        if (! $user instanceof Pengguna || $status !== 'AKTIF') {
            auth()->guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw new AuthenticationException('Akun tidak aktif.');
        }

        $user->setAttribute('status_akun', $status);

        return $next($request);
    }
}
