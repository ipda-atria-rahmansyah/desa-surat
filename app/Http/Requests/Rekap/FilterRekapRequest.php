<?php

namespace App\Http\Requests\Rekap;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Memvalidasi filter lama dan filter baru pada halaman Rekapitulasi Surat.
 *
 * Kategori ID diverifikasi kembali oleh RekapData; key legacy dan ID unknown
 * dinormalisasi menjadi semua agar URL lama tidak menghasilkan error 500.
 */
class FilterRekapRequest extends FormRequest
{
    /**
     * Semua pengguna yang sudah login boleh melihat rekapitulasi.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Merapikan nilai filter sebelum validasi agar spasi tidak mengubah hasil.
     */
    protected function prepareForValidation(): void
    {
        // Default eksplisit menjaga kontrak filter agar controller dan RekapData
        // tidak menerima null ketika URL bersih atau input select kosong.
        $this->merge([
            'kategori' => $this->normalizedString('kategori', 'semua'),
            'tanggal_mulai' => is_string($this->tanggal_mulai) ? trim($this->tanggal_mulai) : $this->tanggal_mulai,
            'tanggal_selesai' => is_string($this->tanggal_selesai) ? trim($this->tanggal_selesai) : $this->tanggal_selesai,
            'tahun' => is_string($this->tahun) ? trim($this->tahun) : $this->tahun,
            'periode' => $this->normalizedString('periode', 'semua'),
            'persentase' => $this->normalizedString('persentase', 'semua'),
        ]);
    }

    /**
     * Menyediakan filter tervalidasi dengan key string yang selalu ada.
     *
     * @return array<string, mixed> Filter siap pakai untuk halaman dan CSV.
     */
    public function filters(): array
    {
        $filters = $this->validated();

        return array_merge([
            'kategori' => 'semua',
            'periode' => 'semua',
            'persentase' => 'semua',
        ], $filters);
    }

    /**
     * Menghasilkan filter string siap validasi dengan default yang konsisten.
     *
     * @param  string  $field  Nama parameter query yang dibaca.
     * @param  string  $default  Nilai default untuk parameter kosong atau hilang.
     * @return string Nilai filter yang selalu bertipe string.
     */
    private function normalizedString(string $field, string $default): string
    {
        $value = $this->input($field);

        return is_string($value) && trim($value) !== '' ? trim($value) : $default;
    }

    /**
     * Aturan filter sesuai empat kategori resmi dan validator project.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'kategori' => ['nullable', 'string', 'max:50'],
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'tahun' => ['nullable', 'integer', 'digits:4'],
            'periode' => ['nullable', 'in:semua,bulan_ini,tiga_bulan,tahun_ini'],
            'persentase' => ['nullable', 'in:semua,tinggi,sedang,rendah'],
        ];
    }

    /**
     * Menyediakan pesan validasi yang mudah dipahami operator desa.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori.string' => 'Kategori surat tidak valid.',
            'tanggal_mulai.date_format' => 'Tanggal mulai harus berformat tanggal yang valid.',
            'tanggal_selesai.date_format' => 'Tanggal selesai harus berformat tanggal yang valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'tahun.integer' => 'Tahun tidak valid.',
            'tahun.digits' => 'Tahun harus terdiri dari 4 angka.',
            'periode.in' => 'Periode tidak valid.',
            'persentase.in' => 'Filter persentase tidak valid.',
        ];
    }

    /**
     * Mengubah nama field teknis menjadi label Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kategori' => 'Kategori',
            'tanggal_mulai' => 'Tanggal mulai',
            'tanggal_selesai' => 'Tanggal selesai',
            'tahun' => 'Tahun',
            'periode' => 'Periode',
            'persentase' => 'Persentase',
        ];
    }
}
