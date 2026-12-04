<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ActivateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'size:64'],
            'username' => ['required', 'string', 'min:3', 'max:50'],
            'password' => ['required', 'string', 'min:3', 'max:200', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required' => 'Tautan aktivasi tidak lengkap.',
            'token.size' => 'Tautan aktivasi tidak valid.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.max' => 'Username maksimal 50 karakter.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 3 karakter.',
            'password.max' => 'Password baru maksimal 200 karakter.',
            'password.confirmed' => 'Ulangi password harus sama dengan password baru.',
        ];
    }
}
