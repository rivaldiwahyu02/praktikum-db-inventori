<?php

namespace App\Services;

use App\Models\Barang;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BarangService
{
    private const WRITABLE_FIELDS = [
        'kode_barang',
        'nama_barang',
        'satuan',
        'id_kategori',
        'harga',
        'stok_minimum',
    ];

    public function all(): Collection
    {
        return Barang::query()->with('kategori')->orderBy('nama_barang')->get();
    }

    public function paginate(array $filters = [])
    {
        return Barang::query()->with('kategori')
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(function ($sub) use ($search): void {
                $sub->where('nama_barang', 'like', '%'.$search.'%')->orWhere('kode_barang', 'like', '%'.$search.'%');
            }))
            ->when($filters['id_kategori'] ?? null, fn ($q, $id) => $q->where('id_kategori', $id))
            ->orderBy('nama_barang')->paginate(min(max((int) ($filters['per_page'] ?? 20), 1), 100));
    }

    public function create(array $attributes): Barang
    {
        return Barang::query()->create($this->onlyMasterFields($attributes))->refresh()->load('kategori');
    }

    public function update(int $id, array $attributes): Barang
    {
        return DB::transaction(function () use ($id, $attributes): Barang {
            $barang = Barang::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $barang->fill($this->onlyMasterFields($attributes))->save();
            return $barang->refresh()->load('kategori');
        });
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $item = Barang::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($item->detailTransaksi()->exists()) throw ValidationException::withMessages(['barang' => 'Barang memiliki riwayat transaksi dan tidak dapat dihapus.']);
            $item->delete();
        });
    }

    private function onlyMasterFields(array $attributes): array
    {
        return array_intersect_key($attributes, array_flip(self::WRITABLE_FIELDS));
    }
}
