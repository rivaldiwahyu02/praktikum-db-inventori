<?php

namespace App\Http\Requests\Barang;

use App\Support\StockMinimumRules;
use App\Models\Barang;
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
        $unit = (string) ($this->input('satuan') ?? (array_key_exists('stok_minimum', $this->all()) ? Barang::query()->whereKey($id)->value('satuan') : ''));

        return [
            'kode_barang' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('barang', 'kode_barang')->ignore($id, 'id_barang')],
            'nama_barang' => ['sometimes', 'required', 'string', 'max:120'],
            'satuan' => ['sometimes', 'required', 'string', 'max:20'],
            'id_kategori' => ['sometimes', 'required', 'integer', 'exists:kategori,id_kategori'],
            'harga' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'stok_minimum' => array_merge(['sometimes'], StockMinimumRules::forUnit($unit)),
            'stok_awal' => ['prohibited'], 'stok_ditambahkan' => ['prohibited'], 'stok_tersedia' => ['prohibited'],
        ];
    }
}
