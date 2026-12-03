<?php

namespace App\Services;

use App\Exceptions\IdempotencyConflict;
use App\Models\Barang;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StocktakeService
{
    public function __construct(private readonly InventorySchemaGate $gate, private readonly StockService $stock) {}

    /** Opens a count session and snapshots system balances before physical counting begins. */
    public function start(array $payload, Pengguna $actor): Transaksi
    {
        $this->gate->assertReady();
        $ids = collect($payload['id_barang'])->map(fn ($id) => (int) $id)->unique()->sort()->values();
        $hash = hash('sha256', json_encode(['actor' => $actor->id_user, 'reason' => $payload['alasan'], 'items' => $ids], JSON_THROW_ON_ERROR));
        try {
            return DB::transaction(function () use ($payload, $actor, $ids, $hash): Transaksi {
            $old = Transaksi::query()->where('nomor_transaksi', $payload['nomor_transaksi'])->lockForUpdate()->first();
            if ($old) {
                if (hash_equals((string) $old->payload_hash, $hash)) return $old->load(['detailTransaksi', 'stockOpnameDetails']);
                throw new IdempotencyConflict();
            }
            $items = Barang::query()->whereIn('id_barang', $ids)->orderBy('id_barang')->lockForUpdate()->get()->keyBy('id_barang');
            if ($items->count() !== $ids->count()) throw ValidationException::withMessages(['id_barang' => 'Satu atau lebih barang tidak ditemukan.']);
            $header = Transaksi::query()->create([
                'nomor_transaksi' => $payload['nomor_transaksi'], 'tanggal' => $payload['tanggal'] ?? now(),
                'jenis' => 'PENYESUAIAN', 'id_user' => $actor->id_user, 'alasan' => $payload['alasan'],
                'status_posting' => 'DRAFT', 'payload_hash' => $hash, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($items as $item) {
                DB::table('stock_opname_detail')->insert([
                    'id_transaksi' => $header->id_transaksi, 'id_barang' => $item->id_barang,
                    'id_detail_transaksi' => null, 'saldo_sistem' => $item->stok_tersedia,
                    'jumlah_fisik' => $item->stok_tersedia, 'satuan_snapshot' => $item->satuan,
                    'counted_by' => $actor->id_user, 'counted_at' => now(), 'alasan' => null,
                ]);
            }
            $this->stock->audit($header, $actor, 'STOCKTAKE_STARTED', null, 'DRAFT');
            return $header->load(['detailTransaksi', 'stockOpnameDetails']);
            }, 3);
        } catch (QueryException $exception) {
            $winner = Transaksi::query()->where('nomor_transaksi', $payload['nomor_transaksi'])->first();
            if ($winner && hash_equals((string) $winner->payload_hash, $hash)) return $winner->load(['detailTransaksi', 'stockOpnameDetails']);
            if ($winner) throw new IdempotencyConflict();
            throw $exception;
        }
    }

    /** Saves measured counts to an open session; the original system snapshot is immutable. */
    public function submitCounts(int $id, array $payload, Pengguna $actor): Transaksi
    {
        $this->gate->assertReady();
        return DB::transaction(function () use ($id, $payload, $actor): Transaksi {
            $header = Transaksi::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($header->jenis !== 'PENYESUAIAN' || $header->status_posting !== 'DRAFT') {
                throw ValidationException::withMessages(['status' => 'Sesi stock opname tidak terbuka untuk pengisian.']);
            }
            $rows = DB::table('stock_opname_detail')->where('id_transaksi', $id)->orderBy('id_barang')->lockForUpdate()->get()->keyBy('id_barang');
            $submitted = collect($payload['details'])->keyBy(fn ($line) => (int) $line['id_barang']);
            if ($rows->keys()->map(fn ($key) => (int) $key)->sort()->values()->all() !== $submitted->keys()->sort()->values()->all()) {
                throw ValidationException::withMessages(['details' => 'Penghitungan harus mencakup tepat seluruh barang sesi.']);
            }
            if ($rows->contains(fn ($row) => $row->alasan !== null)) {
                $same = $rows->every(function ($row, $itemId) use ($submitted, $actor): bool {
                    return (int) $row->counted_by === (int) $actor->id_user
                        && StockService::milli($row->jumlah_fisik) === StockService::milli((string) $submitted->get((int) $itemId)['jumlah_fisik']);
                });
                if ($same) return $header->load(['detailTransaksi', 'stockOpnameDetails']);
                throw ValidationException::withMessages(['details' => 'Hitungan sudah dikirim. Buat sesi baru untuk menghitung ulang.']);
            }
            $items = Barang::query()->whereIn('id_barang', $rows->keys())->orderBy('id_barang')->lockForUpdate()->get()->keyBy('id_barang');
            foreach ($rows as $itemId => $row) {
                $line = $submitted->get((int) $itemId);
                $item = $items->get($itemId);
                if (! $item || $item->satuan !== $row->satuan_snapshot) throw ValidationException::withMessages(['satuan' => 'Satuan barang berubah setelah sesi dimulai. Mulai sesi baru.']);
                $this->assertPhysicalQuantity((string) $line['jumlah_fisik'], $row->satuan_snapshot);
                DB::table('stock_opname_detail')->where('id_opname_detail', $row->id_opname_detail)->update([
                    'jumlah_fisik' => $line['jumlah_fisik'], 'counted_by' => $actor->id_user,
                    'counted_at' => now(), 'alasan' => $header->alasan,
                ]);
            }
            $this->stock->audit($header, $actor, 'STOCKTAKE_COUNTS_SUBMITTED', 'DRAFT', 'DRAFT');
            return $header->refresh()->load(['detailTransaksi', 'stockOpnameDetails']);
        }, 3);
    }

    public function post(int $id, Pengguna $actor): Transaksi
    {
        $this->gate->assertReady();
        return DB::transaction(function () use ($id, $actor): Transaksi {
            $header = Transaksi::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($header->jenis !== 'PENYESUAIAN' || $header->status_posting !== 'DRAFT') {
                throw ValidationException::withMessages(['status' => 'Sesi stock opname tidak dapat diposting.']);
            }
            $counts = DB::table('stock_opname_detail')->where('id_transaksi', $id)->orderBy('id_barang')->lockForUpdate()->get();
            if ($counts->isEmpty()) throw ValidationException::withMessages(['details' => 'Sesi stock opname tidak memiliki hitungan.']);
            if ($counts->contains(fn ($count) => $count->alasan === null)) {
                throw ValidationException::withMessages(['details' => 'Sesi belum menerima hasil hitung fisik.']);
            }
            $items = Barang::query()->whereIn('id_barang', $counts->pluck('id_barang'))->orderBy('id_barang')->lockForUpdate()->get()->keyBy('id_barang');
            foreach ($counts as $count) {
                $item = $items->get($count->id_barang);
                if (! $item || $item->satuan !== $count->satuan_snapshot || StockService::milli($item->stok_tersedia) !== StockService::milli($count->saldo_sistem)) {
                    throw ValidationException::withMessages(['cutoff' => 'Saldo berubah sejak penghitungan. Sesi harus dihitung ulang.']);
                }
                $this->assertPhysicalQuantity((string) $count->jumlah_fisik, $item->satuan);
                $before = StockService::milli((string) $count->saldo_sistem);
                $physical = StockService::milli((string) $count->jumlah_fisik);
                $delta = $physical - $before;
                if ($delta === 0) continue;
                $direction = $delta > 0 ? 'TAMBAH' : 'KURANG';
                $detailId = DB::table('detail_transaksi')->insertGetId([
                    'id_transaksi' => $id, 'id_barang' => $item->id_barang,
                    'jumlah' => StockService::decimal(abs($delta)), 'arah_stok' => $direction,
                    'id_detail_asal' => null, 'satuan_snapshot' => $item->satuan,
                    'kode_barang_snapshot' => $item->kode_barang, 'nama_barang_snapshot' => $item->nama_barang,
                    'kondisi_barang' => null,
                ]);
                $item->forceFill(['stok_tersedia' => StockService::decimal($physical)])->save();
                DB::table('stock_opname_detail')->where('id_opname_detail', $count->id_opname_detail)->update(['id_detail_transaksi' => $detailId]);
            }
            $header->forceFill(['status_posting' => 'POSTED', 'posted_at' => now(), 'posted_by' => $actor->id_user])->save();
            $this->stock->audit($header, $actor, 'STOCKTAKE_POSTED', 'DRAFT', 'POSTED');
            return $header->refresh()->load(['detailTransaksi', 'stockOpnameDetails']);
        }, 3);
    }

    private function assertPhysicalQuantity(string $value, string $unit): void
    {
        if (! preg_match('/^\d+(?:\.\d{1,3})?$/', $value)) throw ValidationException::withMessages(['jumlah_fisik' => 'Jumlah fisik tidak valid.']);
        if (in_array(mb_strtolower($unit), ['kg', 'liter'], true)) return;
        if (in_array(mb_strtolower($unit), ['pack','pcs','roll','unit','tabung','botol','box','kaleng'], true) && StockService::milli($value) % 1000 === 0) return;
        throw ValidationException::withMessages(['jumlah_fisik' => 'Aturan satuan untuk barang ini belum ditetapkan.']);
    }
}
