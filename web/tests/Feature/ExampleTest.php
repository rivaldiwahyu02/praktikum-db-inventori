<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_root_redirects_to_login_for_a_guest(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk ke akun')->assertSee('Aktifkan akun');
    }

    public function test_application_pages_require_an_active_authenticated_user(): void
    {
        $this->get('/app/dashboard')->assertRedirect('/login');

        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap' => 'Petugas Demo', 'username' => 'petugas-ui', 'role' => 'PETUGAS',
            'password_hash' => null, 'status_akun' => 'AKTIF',
        ], 'id_user');
        $this->actingAs(Pengguna::query()->findOrFail($id), 'web')
            ->get('/app/dashboard')->assertOk()->assertSee('Inventori Kafe');
    }

    public function test_reconciliation_page_is_forbidden_for_petugas(): void
    {
        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap' => 'Petugas Demo', 'username' => 'petugas-recon', 'role' => 'PETUGAS',
            'password_hash' => null, 'status_akun' => 'AKTIF',
        ], 'id_user');
        $this->actingAs(Pengguna::query()->findOrFail($id), 'web')
            ->get('/app/rekonsiliasi')->assertForbidden();
    }
}
