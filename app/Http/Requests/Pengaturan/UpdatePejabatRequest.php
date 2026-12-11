<?php

namespace App\Http\Requests\Pengaturan;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePejabatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'nama_pejabat' => ['required', 'string', 'max:150'],
            'jabatan' => ['required', 'string', 'max:100'],
            'nip' => ['nullable', 'string', 'max:30', 'regex:/^\d+$/'],
            'pangkat' => ['nullable', 'string', 'max:100'],
            'status_aktif' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $nullableText = static function (mixed $value): ?string {
            if (! is_string($value)) {
                return $value === null ? null : (string) $value;
            }

            $value = trim($value);

            return $value === '' ? null : $value;
        };

        $nip = $nullableText($this->input('nip'));

        if ($nip !== null) {
            $nip = preg_replace('/[\s.\-]+/', '', $nip);
        }

        $this->merge([
            'nama_pejabat' => is_string($this->input('nama_pejabat'))
                ? trim($this->input('nama_pejabat'))
                : $this->input('nama_pejabat'),
            'jabatan' => is_string($this->input('jabatan'))
                ? trim($this->input('jabatan'))
                : $this->input('jabatan'),
            'nip' => $nip,
            'pangkat' => $nullableText($this->input('pangkat')),
            'status_aktif' => $this->has('status_aktif')
                ? $this->boolean('status_aktif')
                : false,
        ]);
    }

    public function attributes(): array
    {
        return [
            'nama_pejabat' => 'Nama Pejabat',
            'jabatan' => 'Jabatan',
            'nip' => 'NIP',
            'pangkat' => 'Pangkat',
            'status_aktif' => 'Status Aktif',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
            'regex' => ':attribute harus berupa angka.',
            'boolean' => ':attribute tidak valid.',
        ];
    }
}
