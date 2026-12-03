<?php

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(PreventRequestForgery::class);

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
        ]);
        DB::setDefaultConnection('sqlite');
        DB::purge('sqlite');

        if (DB::connection()->getDriverName() !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:') {
            throw new LogicException('Backend tests must use an isolated in-memory SQLite database.');
        }

        $this->createTestSchema();
    }

    private function createTestSchema(): void
    {
        Schema::create('pengguna', function (Blueprint $table): void {
            $table->increments('id_user');
            $table->string('nama_lengkap', 100);
            $table->string('username', 50)->unique();
            $table->string('role', 20)->default('PETUGAS');
            $table->string('password_hash')->nullable();
            $table->string('status_akun', 20)->default('PENDING');
            $table->string('activation_token_hash', 64)->nullable()->unique();
            $table->dateTime('activation_expires_at')->nullable();
        });

        Schema::create('kategori', function (Blueprint $table): void {
            $table->increments('id_kategori');
            $table->string('nama_kategori', 80)->unique();
            $table->string('jenis_bahan', 20)->default('PRIMER');
            $table->string('satuan_basis', 30)->default('Unit');
        });

        Schema::create('barang', function (Blueprint $table): void {
            $table->increments('id_barang');
            $table->string('kode_barang', 30)->unique();
            $table->string('nama_barang', 120);
            $table->string('satuan', 20)->default('pcs');
            $table->unsignedInteger('id_kategori');
            $table->decimal('harga', 12, 2)->default(0);
            $table->integer('stok_awal')->default(0);
            $table->integer('stok_ditambahkan')->default(0);
            $table->integer('stok_tersedia')->default(0);
            $table->integer('stok_minimum')->default(5);
        });

        Schema::create('transaksi', function (Blueprint $table): void {
            $table->increments('id_transaksi');
            $table->string('nomor_transaksi', 40)->unique();
            $table->dateTime('tanggal')->useCurrent();
            $table->string('jenis', 20);
            $table->unsignedInteger('id_user');
            $table->text('keterangan')->nullable();
        });

        Schema::create('detail_transaksi', function (Blueprint $table): void {
            $table->increments('id_detail');
            $table->unsignedInteger('id_transaksi');
            $table->unsignedInteger('id_barang');
            $table->integer('jumlah');
        });
    }
}
