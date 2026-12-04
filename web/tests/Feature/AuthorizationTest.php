<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    public function test_unauthenticated_user_cannot_access_protected_master_routes(): void
    {
        $this->getJson('/api/categories')->assertUnauthorized();
        $this->postJson('/api/categories', [
            'nama_kategori' => 'Bahan Baru',
            'jenis_bahan' => 'PRIMER',
            'satuan_basis' => 'kg',
        ])->assertUnauthorized();
    }

    public function test_petugas_can_read_but_cannot_write_master_data(): void
    {
        $this->createAndLogin('petugas', 'PETUGAS');

        $this->getJson('/api/categories')->assertOk();
        $this->postJson('/api/categories', [
            'nama_kategori' => 'Tidak Diizinkan',
            'jenis_bahan' => 'PRIMER',
            'satuan_basis' => 'kg',
        ])->assertForbidden();
    }

    public function test_petugas_cannot_bypass_reconciliation_access_by_direct_route_or_api(): void
    {
        $this->createAndLogin('recon-petugas', 'PETUGAS');

        $this->get('/app/rekonsiliasi')->assertForbidden();
        $this->getJson('/api/stock/reconciliation')->assertForbidden();
    }

    public function test_manager_can_open_reconciliation_and_read_empty_ledger(): void
    {
        $this->createAndLogin('recon-manager', 'MANAJER');

        $this->get('/app/rekonsiliasi')->assertOk();
        $this->getJson('/api/stock/reconciliation')
            ->assertOk()
            ->assertJsonPath('jumlah_barang', 0);
    }

    public function test_manager_can_create_master_data_and_admin_can_update_it(): void
    {
        $this->createAndLogin('manager', 'MANAJER');

        $this->postJson('/api/categories', [
            'nama_kategori' => 'Bahan Kering',
            'jenis_bahan' => 'PRIMER',
            'satuan_basis' => 'kg',
        ])->assertCreated()->assertJsonPath('data.nama_kategori', 'Bahan Kering');

        auth()->logout();
        $this->createAndLogin('admin', 'ADMIN');
        $this->putJson('/api/categories/1', ['nama_kategori' => 'Bahan Kering Updated'])
            ->assertOk()->assertJsonPath('data.nama_kategori', 'Bahan Kering Updated');
    }

    public function test_inactive_account_is_logged_out_on_every_protected_request(): void
    {
        $userId = $this->createAndLogin('inactive-check', 'PETUGAS');
        DB::table('pengguna')->where('id_user', $userId)->update(['status_akun' => 'NONAKTIF']);

        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->assertGuest('web');
    }

    private function createAndLogin(string $username, string $role): int
    {
        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap' => $username,
            'username' => $username,
            'role' => $role,
            'password_hash' => Hash::make('Correct-Password-123!'),
            'status_akun' => 'AKTIF',
        ], 'id_user');

        $this->postJson('/api/auth/login', [
            'username' => $username,
            'password' => 'Correct-Password-123!',
        ])->assertOk();

        return $id;
    }
}
