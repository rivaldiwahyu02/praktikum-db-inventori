<?php

namespace App\Services;

use App\Models\Barang;
use Illuminate\Database\Eloquent\Collection;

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

    public function create(array $attributes): Barang
    {
        return Barang::query()->create($this->onlyMasterFields($attributes))->refresh()->load('kategori');
    }

    public function update(int $id, array $attributes): Barang
    {
        $barang = Barang::query()->findOrFail($id);
        $barang->fill($this->onlyMasterFields($attributes))->save();

        return $barang->refresh()->load('kategori');
    }

    private function onlyMasterFields(array $attributes): array
    {
        return array_intersect_key($attributes, array_flip(self::WRITABLE_FIELDS));
    }
}
