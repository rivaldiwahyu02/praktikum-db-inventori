<?php

namespace App\Http\Requests\Kategori;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'nama_kategori' => ['sometimes', 'required', 'string', 'max:80', Rule::unique('kategori', 'nama_kategori')->ignore($id, 'id_kategori')],
            'jenis_bahan' => ['sometimes', 'required', Rule::in(['PRIMER', 'SEKUNDER'])],
            'satuan_basis' => ['sometimes', 'required', 'string', 'max:30'],
        ];
    }
}
