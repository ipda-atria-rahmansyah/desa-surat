<?php

namespace App\Http\Requests\Surat;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Memvalidasi alasan pembatalan surat sebelum status dan audit diubah.
 *
 * Request ini menjadi batas server-side untuk modal Arsip dan form hasil surat,
 * sehingga alasan kosong, terlalu singkat, atau melebihi batas tidak pernah
 * masuk ke transaksi pembatalan sesuai aturan validator project.
 */
class BatalkanSuratRequest extends FormRequest
{
    /**
     * Pengguna yang login dapat mengirim request; hak atas surat diverifikasi
     * kembali di dalam transaksi agar Admin dan pembuat surat mengikuti aturan
     * yang sama untuk semua pintu masuk pembatalan.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Merapikan spasi tepi sebelum validasi agar nilai yang disimpan konsisten.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'alasan' => is_string($this->input('alasan'))
                ? trim($this->input('alasan'))
                : $this->input('alasan'),
        ]);
    }

    /**
     * Alasan wajib berisi teks bermakna antara 10 dan 500 karakter.
     *
     * @return array<string, array<int, string>> Aturan validasi alasan.
     */
    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'min:10', 'max:500'],
            'source' => ['nullable', 'in:arsip'],
            'surat_id' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:100'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date'],
            'status' => ['nullable', 'in:draft,selesai,dibatalkan'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Menetapkan error bag terpisah agar error modal tidak tercampur dengan
     * filter Arsip atau form lain pada halaman.
     *
     * @var string
     */
    protected $errorBag = 'batalSurat';

    /**
     * Menyediakan pesan validasi Bahasa Indonesia untuk operator desa.
     *
     * @return array<string, string> Pesan validasi.
     */
    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.string' => 'Alasan pembatalan tidak valid.',
            'alasan.min' => 'Alasan pembatalan minimal 10 karakter.',
            'alasan.max' => 'Alasan pembatalan maksimal 500 karakter.',
            'source.in' => 'Sumber permintaan tidak valid.',
            'surat_id.integer' => 'Surat tidak valid.',
            'surat_id.min' => 'Surat tidak valid.',
            'q.max' => 'Pencarian maksimal 100 karakter.',
            'tanggal_mulai.date' => 'Tanggal mulai tidak valid.',
            'tanggal_selesai.date' => 'Tanggal selesai tidak valid.',
            'status.in' => 'Status surat tidak valid.',
            'page.integer' => 'Halaman tidak valid.',
            'page.min' => 'Halaman tidak valid.',
        ];
    }

    /**
     * Menampilkan nama input yang mudah dipahami pada pesan fallback Laravel.
     *
     * @return array<string, string> Nama atribut validasi.
     */
    public function attributes(): array
    {
        return [
            'alasan' => 'Alasan pembatalan',
            'source' => 'Sumber permintaan',
            'q' => 'Pencarian',
            'tanggal_mulai' => 'Tanggal mulai',
            'tanggal_selesai' => 'Tanggal selesai',
            'status' => 'Status surat',
            'page' => 'Halaman',
        ];
    }
}
