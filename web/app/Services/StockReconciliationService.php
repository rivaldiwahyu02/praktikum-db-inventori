<?php

namespace App\Services;

use App\Exceptions\InventorySchemaUnavailable;
use App\Models\Barang;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Read-only ledger comparison; the baseline interpretation is still a business decision. */
class StockReconciliationService
{
    public function report(): array
    {
        if (! Schema::hasColumn('transaksi', 'status_posting') || ! Schema::hasColumn('detail_transaksi', 'arah_stok')) {
            throw new InventorySchemaUnavailable();
        }

        return DB::transaction(function (): array {
            $deltas = DB::table('detail_transaksi as d')
                ->join('transaksi as t', 't.id_transaksi', '=', 'd.id_transaksi')
                ->where('t.status_posting', 'POSTED')->whereIn('d.arah_stok', ['TAMBAH', 'KURANG'])
                ->groupBy('d.id_barang')
                ->select('d.id_barang')
                ->selectRaw("SUM(CASE WHEN d.arah_stok='TAMBAH' THEN d.jumlah ELSE -d.jumlah END) AS ledger_delta")
                ->get()->keyBy('id_barang');

        $rows = Barang::query()->orderBy('id_barang')->get(['id_barang', 'kode_barang', 'nama_barang', 'satuan', 'stok_awal', 'stok_tersedia']);
        $items = $rows->map(function (Barang $item) use ($deltas): array {
            $opening = StockService::milli($item->stok_awal);
            $delta = StockService::milli($deltas->get($item->id_barang)?->ledger_delta ?? '0', true);
            $expected = $opening + $delta;
            $stored = StockService::milli($item->stok_tersedia);
            return [
                'id_barang' => $item->id_barang, 'kode_barang' => $item->kode_barang,
                'nama_barang' => $item->nama_barang, 'satuan' => $item->satuan,
                'saldo_tersimpan' => StockService::decimal($stored),
                'saldo_ledger_dibandingkan' => StockService::decimal($expected),
                'selisih' => StockService::decimal($stored - $expected),
                'cocok' => $stored === $expected,
            ];
        });

            return [
                'basis' => 'stok_awal + detail POSTED berarah TAMBAH/KURANG; stok_ditambahkan tidak ditambahkan lagi',
                'status_semantik' => 'Rekomendasi untuk pemeriksaan; makna baseline dan rumus bisnis resmi masih memerlukan persetujuan.',
                'jumlah_barang' => $items->count(),
                'jumlah_selisih' => $items->where('cocok', false)->count(),
                'data' => $items->values(),
            ];
        });
    }
}
