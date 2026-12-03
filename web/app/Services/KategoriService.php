<?php

namespace App\Services;

use App\Models\Kategori;
use Illuminate\Database\Eloquent\Collection;

class KategoriService
{
    public function all(): Collection
    {
        return Kategori::query()->orderBy('nama_kategori')->get();
    }

    public function create(array $attributes): Kategori
    {
        return Kategori::query()->create($attributes);
    }

    public function update(int $id, array $attributes): Kategori
    {
        $kategori = Kategori::query()->findOrFail($id);
        $kategori->fill($attributes)->save();

        return $kategori->refresh();
    }
}
