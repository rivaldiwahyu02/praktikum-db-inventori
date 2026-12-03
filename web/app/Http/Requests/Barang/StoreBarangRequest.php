<?php

namespace App\Http\Requests\Barang;

use App\Support\StockMinimumRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kode_barang' => ['required', 'string', 'max:30', 'unique:barang,kode_barang'],
            'nama_barang' => ['required', 'string', 'max:120'],
            'satuan' => ['required', 'string', 'max:20'],
            'id_kategori' => ['required', 'integer', 'exists:kategori,id_kategori'],
            'harga' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            // The active INT schema stays integer-only; an approved DECIMAL target can use fractions for kg/liter.
            'stok_minimum' => array_merge(['sometimes'], StockMinimumRules::forUnit((string) $this->input('satuan', ''))),
            'stok_awal' => ['prohibited'], 'stok_ditambahkan' => ['prohibited'], 'stok_tersedia' => ['prohibited'],
        ];
    }
}
