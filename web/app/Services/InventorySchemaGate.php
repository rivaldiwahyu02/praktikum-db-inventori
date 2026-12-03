<?php

namespace App\Services;

use App\Exceptions\StockPostingDisabled;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Fail-closed check for the reviewed Fase 2 posting schema and trigger cutover. */
class InventorySchemaGate
{
    private const REQUIRED_COLUMNS = [
        'barang' => ['stok_awal', 'stok_ditambahkan', 'stok_tersedia', 'stok_minimum'],
        'transaksi' => ['status_posting', 'posted_at', 'posted_by', 'alasan', 'id_transaksi_asal', 'payload_hash', 'created_at', 'updated_at'],
        'detail_transaksi' => ['jumlah', 'arah_stok', 'id_detail_asal', 'satuan_snapshot', 'kode_barang_snapshot', 'nama_barang_snapshot', 'kondisi_barang'],
        'audit_transaksi' => ['id_transaksi', 'id_user', 'jenis_event', 'status_sebelum', 'status_sesudah', 'alasan', 'idempotency_key', 'event_at'],
        'stock_opname_detail' => ['id_transaksi', 'id_barang', 'id_detail_transaksi', 'saldo_sistem', 'jumlah_fisik', 'satuan_snapshot', 'counted_by', 'counted_at', 'alasan'],
    ];

    public function assertReady(): void
    {
        foreach (self::REQUIRED_COLUMNS as $table => $columns) {
            if (! Schema::hasColumns($table, $columns)) {
                throw new StockPostingDisabled();
            }
        }

        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite' && class_exists(\PHPUnit\Framework\TestCase::class) && config('database.connections.sqlite.database') === ':memory:') {
            $testWriter = DB::selectOne("SELECT COUNT(*) AS aggregate FROM sqlite_master WHERE type = 'trigger' AND tbl_name IN ('barang','transaksi','detail_transaksi')");
            if ((int) ($testWriter->aggregate ?? 0) !== 0) throw new StockPostingDisabled();
            return; // Isolated integration schema only; it proves nothing about MariaDB cutover.
        }

        if ($driver !== 'mysql') {
            throw new StockPostingDisabled();
        }

        if (! config('inventory.stock_posting_enabled', false)) {
            throw new StockPostingDisabled();
        }

        $activeWriter = DB::selectOne(
            "SELECT COUNT(*) AS aggregate FROM information_schema.TRIGGERS
             WHERE TRIGGER_SCHEMA = DATABASE()
               AND (EVENT_OBJECT_TABLE IN ('barang', 'transaksi', 'detail_transaksi')
                    OR ACTION_STATEMENT REGEXP 'stok_(tersedia|ditambahkan|awal)')"
        );

        if ((int) ($activeWriter->aggregate ?? 0) !== 0) {
            throw new StockPostingDisabled();
        }

        $engines = DB::select("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('barang','transaksi','detail_transaksi','audit_transaksi','stock_opname_detail')");
        if (count($engines) !== 5 || collect($engines)->contains(fn ($row) => strtoupper((string) $row->ENGINE) !== 'INNODB')) {
            throw new StockPostingDisabled();
        }

        $quantityColumns = DB::select("SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, NUMERIC_PRECISION, NUMERIC_SCALE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND ((TABLE_NAME='barang' AND COLUMN_NAME IN ('stok_awal','stok_ditambahkan','stok_tersedia','stok_minimum')) OR (TABLE_NAME='detail_transaksi' AND COLUMN_NAME='jumlah'))");
        if (count($quantityColumns) !== 5 || collect($quantityColumns)->contains(fn ($row) => strtolower((string) $row->DATA_TYPE) !== 'decimal' || (int) $row->NUMERIC_PRECISION !== 12 || (int) $row->NUMERIC_SCALE !== 3)) {
            throw new StockPostingDisabled();
        }

        $headerTypes = DB::select("SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='transaksi' AND COLUMN_NAME IN ('jenis','status_posting')");
        $types = collect($headerTypes)->keyBy('COLUMN_NAME');
        if (count($headerTypes) !== 2
            || ($types['status_posting']->IS_NULLABLE ?? 'YES') !== 'NO'
            || ! str_contains((string) ($types['jenis']->COLUMN_TYPE ?? ''), 'RETUR_DARI_PENGGUNA')
            || ! str_contains((string) ($types['jenis']->COLUMN_TYPE ?? ''), 'KOMPENSASI')) {
            throw new StockPostingDisabled();
        }

        $unmappedHeaders = DB::table('transaksi')->whereNull('status_posting')->count();
        $unmappedPostedDetails = DB::table('detail_transaksi as d')->join('transaksi as t', 't.id_transaksi', '=', 'd.id_transaksi')
            ->where('t.status_posting', 'POSTED')->whereNull('d.arah_stok')
            ->where(function ($query): void {
                $query->where('t.jenis', '<>', 'RETUR_DARI_PENGGUNA')->orWhereNull('d.kondisi_barang')->orWhereNotIn('d.kondisi_barang', ['RUSAK', 'KARANTINA']);
            })->count();
        if ($unmappedHeaders !== 0 || $unmappedPostedDetails !== 0) throw new StockPostingDisabled();

        $foreignKeys = DB::select("SELECT COUNT(*) AS aggregate FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL AND ((TABLE_NAME='transaksi' AND COLUMN_NAME IN ('posted_by','id_transaksi_asal')) OR (TABLE_NAME='detail_transaksi' AND COLUMN_NAME='id_detail_asal') OR (TABLE_NAME='audit_transaksi' AND COLUMN_NAME IN ('id_transaksi','id_user')) OR (TABLE_NAME='stock_opname_detail' AND COLUMN_NAME IN ('id_transaksi','id_barang','id_detail_transaksi','counted_by')))");
        if ((int) ($foreignKeys[0]->aggregate ?? 0) < 9) throw new StockPostingDisabled();

        $uniqueKeys = DB::select("SELECT COUNT(*) AS aggregate FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND NON_UNIQUE=0 AND ((TABLE_NAME='transaksi' AND COLUMN_NAME='nomor_transaksi') OR (TABLE_NAME='audit_transaksi' AND COLUMN_NAME='idempotency_key') OR (TABLE_NAME='stock_opname_detail' AND INDEX_NAME='uq_opname_transaksi_barang'))");
        if ((int) ($uniqueKeys[0]->aggregate ?? 0) < 4) throw new StockPostingDisabled();

        $checks = DB::select("SELECT COUNT(*) AS aggregate FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND CONSTRAINT_TYPE='CHECK' AND CONSTRAINT_NAME IN ('chk_pengguna_active_has_password','chk_barang_stok_awal_nonnegative','chk_barang_stok_ditambahkan_nonnegative','chk_barang_stok_tersedia_nonnegative','chk_barang_stok_minimum_nonnegative','chk_detail_jumlah_positive','chk_opname_saldo_nonnegative','chk_opname_fisik_nonnegative')");
        if ((int) ($checks[0]->aggregate ?? 0) < 8) throw new StockPostingDisabled();
    }
}
