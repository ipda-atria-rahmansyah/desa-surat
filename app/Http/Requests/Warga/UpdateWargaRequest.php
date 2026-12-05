<?php

namespace App\Http\Requests\Warga;

use App\Models\Warga;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWargaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        $textFields = [
            'nama_lengkap',
            'tempat_lahir',
            'jenis_kelamin',
            'alamat',
            'rt',
            'rw',
            'kedusunan',
            'shdk',
            'agama',
            'status_perkawinan',
            'pendidikan_terakhir',
            'pekerjaan',
            'nama_ibu',
            'nama_ayah',
        ];

        foreach ($textFields as $field) {
            $data[$field] = trim((string) $this->input($field, ''));
        }

        $data['nik'] = preg_replace(
            '/[\s-]+/',
            '',
            (string) $this->input('nik', '')
        );

        $data['no_kk'] = preg_replace(
            '/[\s-]+/',
            '',
            (string) $this->input('no_kk', '')
        );

        $this->merge($data);
    }

    public function rules(): array
    {
        /** @var Warga $warga */
        $warga = $this->route('warga');

        return [
            'nama_lengkap' => [
                'required',
                'string',
                'min:3',
                'max:150',
                "regex:/^[\pL\s\.\,\'\-]+$/u",
            ],

            'no_kk' => ['nullable', 'string', 'digits:16'],

            'nik' => [
                'required',
                'string',
                'digits:16',
                Rule::unique('tbmaster_warga', 'nik')
                    ->ignore($warga->id_warga, 'id_warga'),
            ],

            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
            'rt' => ['nullable', 'string', 'regex:/^\d{1,3}$/'],
            'rw' => ['nullable', 'string', 'regex:/^\d{1,3}$/'],
            'kedusunan' => ['nullable', 'string', 'max:100'],
            'shdk' => ['nullable', 'string', 'max:50'],
            'agama' => ['nullable', 'string', 'max:30'],
            'status_perkawinan' => ['nullable', 'string', 'max:50'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:100'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
            'nama_ibu' => ['nullable', 'string', 'max:150'],
            'nama_ayah' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_lengkap' => 'Nama Lengkap',
            'no_kk' => 'Nomor KK',
            'nik' => 'NIK',
            'tempat_lahir' => 'Tempat Lahir',
            'tanggal_lahir' => 'Tanggal Lahir',
            'jenis_kelamin' => 'Jenis Kelamin',
            'alamat' => 'Alamat',
            'rt' => 'RT',
            'rw' => 'RW',
            'kedusunan' => 'Kedusunan',
            'shdk' => 'SHDK',
            'agama' => 'Agama',
            'status_perkawinan' => 'Status Perkawinan',
            'pendidikan_terakhir' => 'Pendidikan Terakhir',
            'pekerjaan' => 'Pekerjaan',
            'nama_ibu' => 'Nama Ibu',
            'nama_ayah' => 'Nama Ayah',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'nik.digits' => ':attribute harus terdiri dari 16 angka.',
            'no_kk.digits' => ':attribute harus terdiri dari 16 angka.',
            'nama_lengkap.min' => ':attribute minimal :min karakter.',
            'nama_lengkap.max' => ':attribute maksimal :max karakter.',
            'nama_lengkap.regex' => ':attribute tidak valid.',
            'tanggal_lahir.date' => ':attribute harus berupa tanggal yang valid.',
            'tanggal_lahir.before_or_equal' => ':attribute tidak boleh melebihi hari ini.',
            'rt.regex' => ':attribute harus berupa angka maksimal 3 digit.',
            'rw.regex' => ':attribute harus berupa angka maksimal 3 digit.',
        ];
    }
}
