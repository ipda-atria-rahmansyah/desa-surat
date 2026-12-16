<?php

namespace App\Support\Warga;

/**
 * Menyediakan daftar pilihan resmi yang dipakai form dan Form Request warga.
 *
 * Satu sumber ini mencegah backend menerima nilai yang tidak pernah tersedia
 * pada dropdown form.
 */
final class WargaFormOptions
{
    /**
     * Mengembalikan seluruh pilihan select pada form warga.
     *
     * @return array<string, list<string>> Daftar pilihan per field.
     */
    public static function all(): array
    {
        return [
            'jenis_kelamin' => ['Laki-laki', 'Perempuan'],
            'kedusunan' => ['Pameungpeuk', 'Gunajaya', 'Petir'],
            'shdk' => ['Anak', 'Kepala Keluarga', 'Istri'],
            'agama' => ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Kepercayaan'],
            'status_perkawinan' => ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'],
            'pendidikan_terakhir' => [
                'Tidak/Belum Sekolah',
                'Belum Tamat SD/Sederajat',
                'SD/Sederajat',
                'SMP/Sederajat',
                'SMA/Sederajat',
                'SMK',
                'Diploma I/II',
                'Diploma III',
                'Diploma IV/S1',
                'S2',
                'S3',
            ],
        ];
    }
}