<?php

namespace App\Http\Requests\Transaksi;

use Illuminate\Foundation\Http\FormRequest;

class StartStocktakeRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'nomor_transaksi' => ['required', 'string', 'max:40'],
            'tanggal' => ['sometimes', 'date'], 'alasan' => ['required', 'string', 'max:500'],
            'id_barang' => ['required', 'array', 'min:1'], 'id_barang.*' => ['required', 'integer', 'distinct', 'exists:barang,id_barang'],
            'id_user' => ['prohibited'], 'stok_tersedia' => ['prohibited'], 'jumlah_fisik' => ['prohibited'],
        ];
    }
}
