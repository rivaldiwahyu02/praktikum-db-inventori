<?php

namespace App\Http\Requests\Barang;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'kode_barang' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('barang', 'kode_barang')->ignore($id, 'id_barang')],
            'nama_barang' => ['sometimes', 'required', 'string', 'max:120'],
            'satuan' => ['sometimes', 'required', 'string', 'max:20'],
            'id_kategori' => ['sometimes', 'required', 'integer', 'exists:kategori,id_kategori'],
            'harga' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            // The live database still uses INT(11); accept whole units until the approved DECIMAL change.
            'stok_minimum' => ['sometimes', 'required', 'integer', 'min:0', 'max:2147483647'],
        ];
    }
}
