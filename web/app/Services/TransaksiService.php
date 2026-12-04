<?php

namespace App\Services;

use App\Exceptions\IdempotencyConflict;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class TransaksiService
{
    public function __construct(private readonly StockService $stockService) {}

    /** Create an immutable-payload draft. Detail inserts are blocked until trigger cutover. */
    public function create(array $payload, Pengguna $actor): Transaksi
    {
        $this->stockService->assertPostingEnabled();
        if ($payload['jenis'] === 'PENYESUAIAN') {
            throw ValidationException::withMessages(['jenis' => 'Gunakan alur stock opname untuk PENYESUAIAN.']);
        }
        $normalized = $this->normalize($payload, $actor);
        $hash = hash('sha256', json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        try {
            return DB::transaction(function () use ($payload, $actor, $normalized, $hash): Transaksi {
            $existing = Transaksi::query()->where('nomor_transaksi', $payload['nomor_transaksi'])->lockForUpdate()->first();
            if ($existing) {
                if (hash_equals((string) $existing->payload_hash, $hash)) return $existing->load('detailTransaksi');
                throw new IdempotencyConflict();
            }

            $this->validateSources($payload);
            $header = Transaksi::query()->create([
                'nomor_transaksi' => $payload['nomor_transaksi'],
                'tanggal' => $payload['tanggal'] ?? now(),
                'jenis' => $payload['jenis'], 'id_user' => $actor->id_user,
                'keterangan' => $payload['keterangan'] ?? null,
                'alasan' => $payload['alasan'] ?? null,
                'id_transaksi_asal' => $payload['id_transaksi_asal'] ?? null,
                'status_posting' => 'DRAFT', 'payload_hash' => $hash,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($payload['details'] as $line) {
                $item = DB::table('barang')->where('id_barang', $line['id_barang'])->first();
                if (! $item) throw ValidationException::withMessages(['details' => 'Barang tidak ditemukan.']);
                $this->stockService->assertUnitQuantity((string) $line['jumlah'], $item->satuan);
                DB::table('detail_transaksi')->insert([
                    'id_transaksi' => $header->id_transaksi, 'id_barang' => $line['id_barang'],
                    'jumlah' => $line['jumlah'], 'arah_stok' => null,
                    'id_detail_asal' => $line['id_detail_asal'] ?? null,
                    'satuan_snapshot' => $item->satuan, 'kode_barang_snapshot' => $item->kode_barang,
                    'nama_barang_snapshot' => $item->nama_barang,
                    'kondisi_barang' => $line['kondisi_barang'] ?? null,
                ]);
            }
            $this->stockService->audit($header, $actor, 'DRAFT_CREATED', null, 'DRAFT');
            return $header->load('detailTransaksi');
            }, 3);
        } catch (QueryException $exception) {
            $winner = Transaksi::query()->where('nomor_transaksi', $payload['nomor_transaksi'])->first();
            if ($winner && hash_equals((string) $winner->payload_hash, $hash)) return $winner->load('detailTransaksi');
            if ($winner) throw new IdempotencyConflict();
            throw $exception;
        }
    }

    public function post(int $id, Pengguna $actor): Transaksi
    {
        return $this->stockService->post($id, $actor);
    }

    public function paginate(array $filters = [])
    {
        if (isset($filters['status_posting']) && ! Schema::hasColumn('transaksi', 'status_posting')) {
            throw ValidationException::withMessages(['status_posting' => 'Filter status belum tersedia pada skema database.']);
        }
        $query = Transaksi::query()->with(['pengguna:id_user,nama_lengkap,username,role', 'detailTransaksi.barang:id_barang,kode_barang,nama_barang,satuan']);
        if (Schema::hasTable('stock_opname_detail')) $query->with('stockOpnameDetails');
        return $query
            ->when($filters['jenis'] ?? null, fn ($q, $jenis) => $q->where('jenis', $jenis))
            ->when($filters['status_posting'] ?? null, fn ($q, $status) => $q->where('status_posting', $status))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where('nomor_transaksi', 'like', '%'.$search.'%'))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('tanggal', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('tanggal', '<=', $date))
            ->orderByDesc('tanggal')->orderByDesc('id_transaksi')
            ->paginate(min(max((int) ($filters['per_page'] ?? 20), 1), 100));
    }

    public function find(int $id): Transaksi
    {
        $query = Transaksi::query()->with(['pengguna:id_user,nama_lengkap,username,role', 'detailTransaksi.barang:id_barang,kode_barang,nama_barang,satuan']);
        if (Schema::hasColumn('transaksi', 'id_transaksi_asal')) $query->with('transaksiAsal');
        if (Schema::hasTable('stock_opname_detail')) $query->with('stockOpnameDetails');
        return $query->findOrFail($id);
    }

    public function cancelDraft(int $id, Pengguna $actor): Transaksi
    {
        $this->stockService->assertPostingEnabled();
        return DB::transaction(function () use ($id, $actor): Transaksi {
            $header = Transaksi::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($header->status_posting !== 'DRAFT') throw ValidationException::withMessages(['status' => 'Transaksi posted tidak dapat dibatalkan langsung.']);
            $header->forceFill(['status_posting' => 'DIBATALKAN', 'updated_at' => now()])->save();
            $this->stockService->audit($header, $actor, 'DRAFT_CANCELLED', 'DRAFT', 'DIBATALKAN');
            return $header;
        }, 3);
    }

    private function normalize(array $payload, Pengguna $actor): array
    {
        $lines = array_map(static fn (array $line): array => [
            'id_barang' => (int) $line['id_barang'], 'jumlah' => StockService::decimal(StockService::milli((string) $line['jumlah'])),
            'id_detail_asal' => isset($line['id_detail_asal']) ? (int) $line['id_detail_asal'] : null,
            'kondisi_barang' => $line['kondisi_barang'] ?? null,
        ], $payload['details']);
        usort($lines, static fn ($a, $b) => [$a['id_barang'], $a['id_detail_asal'], $a['jumlah'], $a['kondisi_barang']] <=> [$b['id_barang'], $b['id_detail_asal'], $b['jumlah'], $b['kondisi_barang']]);
        return [
            'jenis' => $payload['jenis'], 'actor' => (int) $actor->id_user, 'tanggal' => $payload['tanggal'] ?? null,
            'keterangan' => $payload['keterangan'] ?? null, 'alasan' => $payload['alasan'] ?? null,
            'id_transaksi_asal' => isset($payload['id_transaksi_asal']) ? (int) $payload['id_transaksi_asal'] : null,
            'details' => $lines,
        ];
    }

    private function validateSources(array $payload): void
    {
        $type = $payload['jenis'];
        $sourceType = match ($type) {
            'RETUR_DARI_PENGGUNA' => 'KELUAR', 'RETUR_KE_PEMASOK' => 'MASUK', 'KOMPENSASI' => ['MASUK', 'KELUAR'], default => null,
        };
        if ($sourceType === null) return;
        $source = DB::table('transaksi')->where('id_transaksi', $payload['id_transaksi_asal'] ?? 0)->lockForUpdate()->first();
        if (! $source || $source->status_posting !== 'POSTED' || ! in_array($source->jenis, (array) $sourceType, true)) {
            throw ValidationException::withMessages(['id_transaksi_asal' => 'Transaksi asal harus ada, sudah diposting, dan sesuai jenis.']);
        }
        foreach ($payload['details'] as $line) {
            if (empty($line['id_detail_asal'])) throw ValidationException::withMessages(['details' => 'Setiap baris wajib merujuk detail asal.']);
            $origin = DB::table('detail_transaksi')->where('id_detail', $line['id_detail_asal'])->lockForUpdate()->first();
            if (! $origin || (int) $origin->id_transaksi !== (int) $source->id_transaksi || (int) $origin->id_barang !== (int) $line['id_barang']) {
                throw ValidationException::withMessages(['details' => 'Detail asal tidak cocok dengan transaksi dan barang.']);
            }
            $expectedDirection = match ($type) {
                'RETUR_DARI_PENGGUNA' => 'KURANG', 'RETUR_KE_PEMASOK' => 'TAMBAH', default => null,
            };
            if ($expectedDirection !== null && $origin->arah_stok !== $expectedDirection) {
                throw ValidationException::withMessages(['details' => 'Arah detail asal tidak sesuai untuk jenis retur.']);
            }
            $item = DB::table('barang')->where('id_barang', $line['id_barang'])->first();
            if (! $item || ! $origin->satuan_snapshot || $origin->satuan_snapshot !== $item->satuan) {
                throw ValidationException::withMessages(['details' => 'Satuan sumber tidak dapat diverifikasi terhadap satuan barang saat ini.']);
            }
            $used = DB::table('detail_transaksi as d')->join('transaksi as t', 't.id_transaksi', '=', 'd.id_transaksi')
                ->where('d.id_detail_asal', $origin->id_detail)->where('t.status_posting', 'POSTED')->sum('d.jumlah');
            if (StockService::milli((string) $used) + StockService::milli((string) $line['jumlah']) > StockService::milli((string) $origin->jumlah)) {
                throw ValidationException::withMessages(['details' => 'Jumlah retur/kompensasi melebihi sisa kuantitas detail asal.']);
            }
        }
    }
}
