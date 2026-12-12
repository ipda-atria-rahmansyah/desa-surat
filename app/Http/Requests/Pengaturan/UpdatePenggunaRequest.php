<?php

namespace App\Http\Requests\Pengaturan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePenggunaRequest extends FormRequest
{
    /** Hanya Admin yang boleh mengubah akun pengguna. */
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /** Menentukan aturan validasi perubahan akun. */
    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:100'],

            'username' => [
                'required',
                'alpha_dash',
                'min:4',
                'max:50',
                Rule::unique('tbmaster_users', 'username')
                    ->ignore($user?->getKey(), 'id_user'),
            ],

            'role' => ['required', 'in:admin,operator'],

            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
            ],
        ];
    }

    /** Merapikan input sebelum validasi. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name'))
                ? trim($this->input('name'))
                : $this->input('name'),

            'username' => is_string($this->input('username'))
                ? trim($this->input('username'))
                : $this->input('username'),

            'password' => $this->filled('password')
                ? $this->input('password')
                : null,
        ]);
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama',
            'username' => 'Username',
            'role' => 'Role',
            'password' => 'Kata sandi',
            'password_confirmation' => 'Konfirmasi kata sandi',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'alpha_dash' => ':attribute hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'unique' => ':attribute sudah digunakan pengguna lain.',
            'confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'min' => ':attribute minimal :min karakter.',
            'max' => ':attribute maksimal :max karakter.',
            'in' => ':attribute tidak valid.',
            'password.regex' => 'Kata sandi harus mengandung minimal satu huruf dan satu angka.',
        ];
    }
}
