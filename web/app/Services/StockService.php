<?php

namespace App\Services;

use App\Exceptions\StockPostingDisabled;
use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function __construct(private readonly InventorySchemaGate $gate) {}

    public function assertPostingEnabled(): void
    {
        $this->gate->assertReady();
    }

    /** Posts a persisted draft exactly once. Caller must not supply a balance. */
    public function post(int $transactionId, Pengguna $actor): Transaksi
    {
        $this->assertPostingEnabled();

        return DB::transaction(function () use ($transactionId, $actor): Transaksi {
            $header = Transaksi::query()->whereKey($transactionId)->lockForUpdate()->firstOrFail();
            if ($header->status_posting === 'POSTED') return $header->load('detailTransaksi');
            if ($header->status_posting !== 'DRAFT') {
                throw ValidationException::withMessages(['status' => 'Transaksi tidak dapat diposting.']);
            }

            $details = DetailTransaksi::query()->where('id_transaksi', $header->id_transaksi)->orderBy('id_barang')->orderBy('id_detail')->get();
            if ($details->isEmpty()) throw ValidationException::withMessages(['details' => 'Transaksi harus memiliki detail.']);

            $this->revalidateSourceLimits($header, $details);

            $ids = $details->pluck('id_barang')->unique()->sort()->values();
            $items = Barang::query()->whereIn('id_barang', $ids)->orderBy('id_barang')->lockForUpdate()->get()->keyBy('id_barang');
            $grouped = $details->groupBy('id_barang');
            $directions = [];

            foreach ($grouped as $itemId => $lines) {
                $item = $items->get($itemId);
                if (! $item) throw ValidationException::withMessages(['details' => 'Barang tidak ditemukan.']);
                $add = 0;
                $subtract = 0;
                foreach ($lines as $line) {
                    $this->assertUnitQuantity($line->jumlah, $item->satuan);
                    $lineQuantity = self::milli($line->jumlah);
                    $lineDirection = $this->directionFor($header, $line);
                    if ($lineDirection === 'TAMBAH') $add += $lineQuantity;
                    if ($lineDirection === 'KURANG') $subtract += $lineQuantity;
                }
                $directions[$itemId] = [$add, $subtract];
                $balance = self::milli($item->stok_tersedia);
                if ($subtract > $balance) {
                    throw ValidationException::withMessages(['details' => "Stok {$item->nama_barang} tidak mencukupi."]);
                }
            }

            foreach ($grouped as $itemId => $lines) {
                [$add, $subtract] = $directions[$itemId];
                $item = $items->get($itemId);
                if ($add !== 0 || $subtract !== 0) {
                    $before = self::milli($item->stok_tersedia);
                    $after = $before + $add - $subtract;
                    if ($after < 0 || $after > 999999999999) {
                        throw ValidationException::withMessages(['details' => 'Saldo hasil transaksi berada di luar rentang DECIMAL yang diizinkan.']);
                    }
                    $item->forceFill(['stok_tersedia' => self::decimal($after)])->save();
                }
                foreach ($lines as $line) {
                    $lineDirection = $this->directionFor($header, $line);
                    $line->forceFill([
                        'arah_stok' => in_array($lineDirection, ['TAMBAH', 'KURANG'], true) ? $lineDirection : null,
                        'satuan_snapshot' => $item->satuan,
                        'kode_barang_snapshot' => $item->kode_barang,
                        'nama_barang_snapshot' => $item->nama_barang,
                    ])->save();
                }
            }

            $header->forceFill(['status_posting' => 'POSTED', 'posted_at' => now(), 'posted_by' => $actor->id_user])->save();
            $this->audit($header, $actor, 'POSTED', 'DRAFT', 'POSTED');

            return $header->refresh()->load('detailTransaksi');
        }, 3);
    }

    public function assertUnitQuantity(string|int|float $raw, string $unit): void
    {
        $value = (string) $raw;
        if (! preg_match('/^\d+(?:\.\d{1,3})?$/', $value) || self::milli($value) <= 0 || self::milli($value) > 999999999999) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah harus positif dengan maksimal tiga angka desimal.']);
        }
        $discrete = ['pack', 'pcs', 'roll', 'unit', 'tabung', 'botol', 'box', 'kaleng'];
        if (in_array(mb_strtolower($unit), $discrete, true) && self::milli($value) % 1000 !== 0) {
            throw ValidationException::withMessages(['jumlah' => 'Satuan ini hanya menerima bilangan bulat.']);
        }
        if (! in_array(mb_strtolower($unit), [...$discrete, 'kg', 'liter'], true)) {
            throw ValidationException::withMessages(['satuan' => 'Aturan untuk satuan barang ini belum ditetapkan.']);
        }
    }

    public static function milli(string|int|float $value, bool $allowNegative = false): int
    {
        // MariaDB DECIMAL arrives as text. SQLite returns numeric values; normalize only that test boundary.
        $s = is_float($value) ? number_format($value, 3, '.', '') : (string) $value;
        if (! preg_match('/^(-?)(\d+)(?:\.(\d{1,3}))?$/', $s, $m) || ($m[1] === '-' && ! $allowNegative)) return 0;
        $result = ((int) $m[2] * 1000) + (int) str_pad($m[3] ?? '', 3, '0');
        return $m[1] === '-' ? -$result : $result;
    }

    public static function decimal(int $milli): string
    {
        $sign = $milli < 0 ? '-' : '';
        $absolute = abs($milli);
        return $sign.intdiv($absolute, 1000).'.'.str_pad((string) ($absolute % 1000), 3, '0', STR_PAD_LEFT);
    }

    public function audit(Transaksi $header, Pengguna $actor, string $event, ?string $before = null, ?string $after = null): void
    {
        $key = hash('sha256', implode('|', [$header->id_transaksi, $event, $header->payload_hash]));
        DB::table('audit_transaksi')->insertOrIgnore([
            'id_transaksi' => $header->id_transaksi, 'id_user' => $actor->id_user,
            'jenis_event' => $event, 'status_sebelum' => $before, 'status_sesudah' => $after,
            'alasan' => $header->alasan, 'idempotency_key' => $key, 'event_at' => now(),
        ]);
    }

    private function directionFor(Transaksi $header, DetailTransaksi $line): string
    {
        return match ($header->jenis) {
            'MASUK' => 'TAMBAH', 'KELUAR' => 'KURANG',
            'RETUR_DARI_PENGGUNA' => $line->kondisi_barang === 'LAYAK' ? 'TAMBAH' : 'TIDAK_ADA',
            'RETUR_KE_PEMASOK' => 'KURANG',
            'KOMPENSASI' => $this->compensationDirection($line),
            default => throw new StockPostingDisabled(), // Adjustment requires its stocktake-specific workflow.
        };
    }

    private function compensationDirection(DetailTransaksi $line): string
    {
        $source = DetailTransaksi::query()->whereKey($line->id_detail_asal)->first();
        if (! $source || ! in_array($source->arah_stok, ['TAMBAH', 'KURANG'], true)) {
            throw ValidationException::withMessages(['details' => 'Detail asal kompensasi tidak valid.']);
        }
        return $source->arah_stok === 'TAMBAH' ? 'KURANG' : 'TAMBAH';
    }

    private function revalidateSourceLimits(Transaksi $header, $details): void
    {
        if (! in_array($header->jenis, ['RETUR_DARI_PENGGUNA', 'RETUR_KE_PEMASOK', 'KOMPENSASI'], true)) return;
        $source = Transaksi::query()->whereKey($header->id_transaksi_asal)->lockForUpdate()->first();
        $expected = match ($header->jenis) {
            'RETUR_DARI_PENGGUNA' => 'KELUAR', 'RETUR_KE_PEMASOK' => 'MASUK', default => ['MASUK', 'KELUAR'],
        };
        if (! $source || $source->status_posting !== 'POSTED' || ! in_array($source->jenis, (array) $expected, true)) {
            throw ValidationException::withMessages(['id_transaksi_asal' => 'Transaksi asal tidak lagi memenuhi syarat.']);
        }
        $originIds = $details->pluck('id_detail_asal')->filter()->unique()->sort()->values();
        $origins = DetailTransaksi::query()->whereIn('id_detail', $originIds)->orderBy('id_detail')->lockForUpdate()->get()->keyBy('id_detail');
        $sourceItemIds = $origins->pluck('id_barang')->unique()->sort()->values();
        $sourceItems = Barang::query()->whereIn('id_barang', $sourceItemIds)->orderBy('id_barang')->lockForUpdate()->get()->keyBy('id_barang');
        foreach ($details->groupBy('id_detail_asal') as $originId => $lines) {
            $origin = $origins->get($originId);
            if (! $origin || (int) $origin->id_transaksi !== (int) $source->id_transaksi) {
                throw ValidationException::withMessages(['details' => 'Detail asal tidak valid.']);
            }
            $expectedDirection = match ($header->jenis) {
                'RETUR_DARI_PENGGUNA' => 'KURANG', 'RETUR_KE_PEMASOK' => 'TAMBAH', default => null,
            };
            if ($expectedDirection !== null && $origin->arah_stok !== $expectedDirection) {
                throw ValidationException::withMessages(['details' => 'Arah detail asal tidak sesuai untuk jenis retur.']);
            }
            $sourceItem = $sourceItems->get($origin->id_barang);
            if (! $sourceItem || ! $origin->satuan_snapshot || $origin->satuan_snapshot !== $sourceItem->satuan) {
                throw ValidationException::withMessages(['details' => 'Satuan sumber tidak lagi cocok dengan master barang.']);
            }
            $already = DB::table('detail_transaksi as d')->join('transaksi as t', 't.id_transaksi', '=', 'd.id_transaksi')
                ->where('d.id_detail_asal', $originId)->where('t.status_posting', 'POSTED')->sum('d.jumlah');
            $requested = $lines->sum(fn ($line) => self::milli($line->jumlah));
            if (self::milli((string) $already) + $requested > self::milli((string) $origin->jumlah)) {
                throw ValidationException::withMessages(['details' => 'Kuantitas kumulatif retur/kompensasi melampaui detail asal.']);
            }
        }
    }
}
