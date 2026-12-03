<?php

namespace App\Http\Requests\Transaksi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nomor_transaksi' => ['required', 'string', 'max:40', 'unique:transaksi,nomor_transaksi'],
            'tanggal' => ['sometimes', 'required', 'date'],
            'jenis' => ['required', Rule::in(['MASUK', 'KELUAR', 'PENYESUAIAN'])],
            'keterangan' => ['nullable', 'string', 'max:65535'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.id_barang' => ['required', 'integer', 'exists:barang,id_barang'],
            'details.*.jumlah' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999999.999'],
            'id_user' => ['prohibited'],
            'arah_stok' => ['prohibited'],
            'stok_tersedia' => ['prohibited'],
        ];
    }
}
