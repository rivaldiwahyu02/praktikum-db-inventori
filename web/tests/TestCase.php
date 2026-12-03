<?php

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\ThrottleRequests;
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
        $this->withoutMiddleware(ThrottleRequests::class);

        config([
            'app.env' => 'testing',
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
            $table->decimal('stok_awal', 12, 3)->default(0);
            $table->decimal('stok_ditambahkan', 12, 3)->default(0);
            $table->decimal('stok_tersedia', 12, 3)->default(0);
            $table->decimal('stok_minimum', 12, 3)->default(5);
            $table->foreign('id_kategori')->references('id_kategori')->on('kategori')->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::create('transaksi', function (Blueprint $table): void {
            $table->increments('id_transaksi');
            $table->string('nomor_transaksi', 40)->unique();
            $table->dateTime('tanggal')->useCurrent();
            $table->string('jenis', 20);
            $table->unsignedInteger('id_user');
            $table->text('keterangan')->nullable();
            $table->string('status_posting', 20)->default('DRAFT');
            $table->dateTime('posted_at')->nullable();
            $table->unsignedInteger('posted_by')->nullable();
            $table->string('alasan', 500)->nullable();
            $table->unsignedInteger('id_transaksi_asal')->nullable();
            $table->string('payload_hash', 64)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->foreign('id_user')->references('id_user')->on('pengguna')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('posted_by')->references('id_user')->on('pengguna')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_transaksi_asal')->references('id_transaksi')->on('transaksi')->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::create('detail_transaksi', function (Blueprint $table): void {
            $table->increments('id_detail');
            $table->unsignedInteger('id_transaksi');
            $table->unsignedInteger('id_barang');
            $table->decimal('jumlah', 12, 3);
            $table->string('arah_stok', 10)->nullable();
            $table->unsignedInteger('id_detail_asal')->nullable();
            $table->string('satuan_snapshot', 20)->nullable();
            $table->string('kode_barang_snapshot', 30)->nullable();
            $table->string('nama_barang_snapshot', 120)->nullable();
            $table->string('kondisi_barang', 20)->nullable();
            $table->foreign('id_transaksi')->references('id_transaksi')->on('transaksi')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_barang')->references('id_barang')->on('barang')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_detail_asal')->references('id_detail')->on('detail_transaksi')->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::create('audit_transaksi', function (Blueprint $table): void {
            $table->bigIncrements('id_audit');
            $table->unsignedInteger('id_transaksi');
            $table->unsignedInteger('id_user')->nullable();
            $table->string('jenis_event', 40);
            $table->string('status_sebelum', 20)->nullable();
            $table->string('status_sesudah', 20)->nullable();
            $table->string('alasan', 500)->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->dateTime('event_at');
            $table->foreign('id_transaksi')->references('id_transaksi')->on('transaksi')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_user')->references('id_user')->on('pengguna')->restrictOnDelete()->cascadeOnUpdate();
        });

        Schema::create('stock_opname_detail', function (Blueprint $table): void {
            $table->bigIncrements('id_opname_detail');
            $table->unsignedInteger('id_transaksi');
            $table->unsignedInteger('id_barang');
            $table->unsignedInteger('id_detail_transaksi')->nullable()->unique();
            $table->decimal('saldo_sistem', 12, 3);
            $table->decimal('jumlah_fisik', 12, 3);
            $table->string('satuan_snapshot', 20);
            $table->unsignedInteger('counted_by');
            $table->dateTime('counted_at');
            $table->string('alasan', 500)->nullable();
            $table->unique(['id_transaksi', 'id_barang']);
            $table->foreign('id_transaksi')->references('id_transaksi')->on('transaksi')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_barang')->references('id_barang')->on('barang')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('id_detail_transaksi')->references('id_detail')->on('detail_transaksi')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('counted_by')->references('id_user')->on('pengguna')->restrictOnDelete()->cascadeOnUpdate();
        });
    }
}
