<?php

namespace App\Http\Requests\Warga;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Memvalidasi periode dan status yang dipakai untuk menghitung serta mengekspor
 * data warga. Nilai count dan kolom tetap ditentukan server.
 */
class ExportWargaRequest extends FormRequest
{
    /**
     * Hanya pengguna yang sudah login boleh meminta data export.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Menormalkan nilai tanggal agar query memakai rentang hari penuh.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'tanggal_mulai' => trim((string) $this->input('tanggal_mulai', '')) ?: null,
            'tanggal_selesai' => trim((string) $this->input('tanggal_selesai', '')) ?: null,
            'status' => trim((string) $this->input('status', '')) ?: null,
        ]);
    }

    /**
     * Aturan tanggal periode dan status warga yang tersedia pada modal export.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ];
    }

    /**
     * Menyediakan nama field yang mudah dipahami operator.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
            'status' => 'status warga',
        ];
    }

    /**
     * Menyediakan pesan validasi periode dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'status.in' => 'Pilihan status warga tidak valid.',
        ];
    }
}
