<?php

namespace App\Http\Requests\Transaksi;

use Illuminate\Foundation\Http\FormRequest;

class SubmitStocktakeCountsRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'details' => ['required', 'array', 'min:1'],
            'details.*.id_barang' => ['required', 'integer', 'distinct'],
            'details.*.jumlah_fisik' => ['required', 'string', 'numeric', 'decimal:0,3', 'min:0', 'max:999999999.999'],
        ];
    }
}
