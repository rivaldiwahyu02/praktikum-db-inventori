<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Services\BarangService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BackendValidationAndServiceTest extends TestCase
{
    public function test_category_request_validates_enum_length_and_uniqueness(): void
    {
        $this->loginAs('ADMIN');

        $this->postJson('/api/categories', [
            'nama_kategori' => str_repeat('x', 81),
            'jenis_bahan' => 'INVALID',
            'satuan_basis' => 'kg',
        ])->assertUnprocessable()->assertJsonValidationErrors(['nama_kategori', 'jenis_bahan']);

        DB::table('kategori')->insert([
            'nama_kategori' => 'Sudah Ada',
            'jenis_bahan' => 'PRIMER',
            'satuan_basis' => 'kg',
        ]);

        $this->postJson('/api/categories', [
            'nama_kategori' => 'Sudah Ada',
            'jenis_bahan' => 'PRIMER',
            'satuan_basis' => 'kg',
        ])->assertUnprocessable()->assertJsonValidationErrors(['nama_kategori']);
    }

    public function test_item_request_checks_foreign_keys_and_decimal_price(): void
    {
        $this->loginAs('ADMIN');

        $this->postJson('/api/items', [
            'kode_barang' => 'BRG-1',
            'nama_barang' => 'Tepung',
            'satuan' => 'kg',
            'id_kategori' => 999,
            'harga' => '1.234',
        ])->assertUnprocessable()->assertJsonValidationErrors(['id_kategori', 'harga']);
    }

    public function test_transaction_request_validates_lines_but_service_never_writes_stock(): void
    {
        $this->loginAs('PETUGAS');
        $categoryId = DB::table('kategori')->insertGetId([
            'nama_kategori' => 'Bahan',
            'jenis_bahan' => 'PRIMER',
            'satuan_basis' => 'kg',
        ], 'id_kategori');
        $itemId = DB::table('barang')->insertGetId([
            'kode_barang' => 'TEP-1',
            'nama_barang' => 'Tepung',
            'satuan' => 'kg',
            'id_kategori' => $categoryId,
            'harga' => 1,
            'stok_awal' => 10,
            'stok_ditambahkan' => 0,
            'stok_tersedia' => 10,
            'stok_minimum' => 1,
        ], 'id_barang');

        $this->postJson('/api/transactions', [
            'nomor_transaksi' => 'TRX-INVALID',
            'jenis' => 'KELUAR',
            'details' => [['id_barang' => 999, 'jumlah' => '-1']],
        ])->assertUnprocessable()->assertJsonValidationErrors(['details.0.id_barang', 'details.0.jumlah']);

        $this->postJson('/api/transactions', [
            'nomor_transaksi' => 'TRX-VALID',
            'jenis' => 'KELUAR',
            'details' => [['id_barang' => $itemId, 'jumlah' => '0.250']],
        ])->assertServiceUnavailable()->assertJsonPath(
            'message',
            'Pencatatan transaksi stok belum diaktifkan.',
        );

        $this->assertDatabaseMissing('transaksi', ['nomor_transaksi' => 'TRX-VALID']);
        $this->assertSame(10, DB::table('barang')->where('id_barang', $itemId)->value('stok_tersedia'));
        $this->assertDatabaseCount('detail_transaksi', 0);
    }

    public function test_barang_service_discards_balance_fields(): void
    {
        $categoryId = DB::table('kategori')->insertGetId([
            'nama_kategori' => 'Bahan',
            'jenis_bahan' => 'PRIMER',
            'satuan_basis' => 'kg',
        ], 'id_kategori');

        $item = app(BarangService::class)->create([
            'kode_barang' => 'GULA-1',
            'nama_barang' => 'Gula',
            'satuan' => 'kg',
            'id_kategori' => $categoryId,
            'harga' => 12000,
            'stok_minimum' => 2,
            'stok_awal' => 90,
            'stok_ditambahkan' => 50,
            'stok_tersedia' => 140,
        ]);

        $this->assertSame(0, $item->stok_awal);
        $this->assertSame(0, $item->stok_ditambahkan);
        $this->assertSame(0, $item->stok_tersedia);
    }

    private function loginAs(string $role): Pengguna
    {
        $id = DB::table('pengguna')->insertGetId([
            'nama_lengkap' => $role,
            'username' => strtolower($role),
            'role' => $role,
            'password_hash' => Hash::make('Correct-Password-123!'),
            'status_akun' => 'AKTIF',
        ], 'id_user');

        $this->postJson('/api/auth/login', [
            'username' => strtolower($role),
            'password' => 'Correct-Password-123!',
        ])->assertOk();

        return Pengguna::query()->findOrFail($id);
    }
}
