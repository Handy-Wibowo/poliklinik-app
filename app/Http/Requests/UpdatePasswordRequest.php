<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi ganti password untuk semua role.
 *
 * Aturan sesuai soal: password lama wajib dan harus cocok dengan akun yang
 * sedang login, password baru minimal 8 karakter dan sama dengan konfirmasi,
 * serta harus berbeda dari password lama. Semua diperiksa di server.
 */
class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route sudah dijaga middleware `auth`, jadi setiap pengguna hanya
        // bisa mengubah password miliknya sendiri.
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'different:current_password',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Password lama wajib diisi.',
            'current_password.current_password' => 'Password lama tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ];
    }

    public function attributes(): array
    {
        return [
            'current_password' => 'password lama',
            'password' => 'password baru',
        ];
    }
}
