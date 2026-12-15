<?php

namespace App\Http\Requests\Pengaturan;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Mengotorisasi permintaan Admin untuk membalik status aktif pejabat.
 *
 * Endpoint ini tidak menerima status baru dari frontend. Server membaca status
 * terkini di dalam transaksi agar nilai yang disimpan tidak dapat dimanipulasi.
 */
class TogglePejabatStatusRequest extends FormRequest
{
    /**
     * Hanya Admin yang boleh mengubah status pejabat penandatangan.
     *
     * @return bool True jika pengguna login memiliki role Admin.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /**
     * Endpoint toggle tidak membutuhkan field dari pengguna.
     *
     * @return array<string, array<int, string>> Aturan input kosong.
     */
    public function rules(): array
    {
        return [];
    }
}
