<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Menolak nilai yang kosong, hanya berisi spasi, atau hanya tanda strip.
 *
 * Rule ini dipakai oleh form warga agar nilai lama seperti "-" tidak dianggap
 * sebagai data yang valid, sementara strip di tengah teks tetap diperbolehkan.
 */
class NotOnlyDashes implements ValidationRule
{
    /**
     * Memvalidasi bahwa nilai mempunyai isi selain spasi dan tanda strip.
     *
     * @param  string  $attribute  Nama field yang divalidasi.
     * @param  mixed  $value  Nilai input dari pengguna.
     * @param  Closure(string): void  $fail  Callback kegagalan validasi.
     * @return void
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '' || preg_match('/^[\s\-–—−]+$/u', $value)) {
            $fail(':attribute wajib diisi dan tidak boleh hanya tanda strip.');
        }
    }
}