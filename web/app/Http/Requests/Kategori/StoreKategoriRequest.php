<?php

namespace App\Http\Requests\Kategori;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_kategori' => ['required', 'string', 'max:80', 'unique:kategori,nama_kategori'],
            'jenis_bahan' => ['required', Rule::in(['PRIMER', 'SEKUNDER'])],
            'satuan_basis' => ['required', 'string', 'max:30'],
        ];
    }
}
