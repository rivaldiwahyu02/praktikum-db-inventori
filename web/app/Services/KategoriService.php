<?php

namespace App\Services;

use App\Models\Kategori;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KategoriService
{
    public function all(): Collection
    {
        return Kategori::query()->orderBy('nama_kategori')->get();
    }

    public function paginate(array $filters = [])
    {
        return Kategori::query()->withCount('barang')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($sub) use ($search): void {
                $sub->where('nama_kategori', 'like', '%'.$search.'%')
                    ->orWhere('jenis_bahan', 'like', '%'.$search.'%');
            }))
            ->orderBy('nama_kategori')
            ->paginate(min(max((int) ($filters['per_page'] ?? 20), 1), 100));
    }

    public function create(array $attributes): Kategori
    {
        return Kategori::query()->create($attributes);
    }

    public function update(int $id, array $attributes): Kategori
    {
        return DB::transaction(function () use ($id, $attributes): Kategori {
            $kategori = Kategori::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $kategori->fill($attributes)->save();
            return $kategori->refresh();
        });
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $category = Kategori::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($category->barang()->exists()) throw ValidationException::withMessages(['kategori' => 'Kategori masih digunakan oleh barang.']);
            $category->delete();
        });
    }
}
