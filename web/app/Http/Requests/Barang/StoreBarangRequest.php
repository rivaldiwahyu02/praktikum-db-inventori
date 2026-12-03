<?php

namespace App\Http\Requests\Barang;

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
            // The live database still uses INT(11); accept whole units until the approved DECIMAL change.
            'stok_minimum' => ['sometimes', 'required', 'integer', 'min:0', 'max:2147483647'],
        ];
    }
}
