<?php

namespace App\Services;

use App\Models\KategoriSurat;
use App\Models\PenomoranSurat;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SuratNumberService
{
    /**
     * Mengambil nomor urut berikutnya berdasarkan kategori dan tahun.
     *
     * Harus dipanggil di dalam transaksi database.
     */
    public function next(
        int $kategoriSuratId,
        int $tahun,
        int $bulan
    ): array {
        if (! DB::transactionLevel()) {
            throw new RuntimeException(
                'Penomoran surat harus dijalankan dalam transaksi database.'
            );
        }

        $kategori = KategoriSurat::query()
            ->whereKey($kategoriSuratId)
            ->firstOrFail();

        // Buat counter jika belum tersedia.
        DB::table('tbtr_penomoran_surat')->insertOrIgnore([
            'kategori_surat_id' => $kategoriSuratId,
            'tahun' => $tahun,
            'nomor_terakhir' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Kunci counter agar tidak digunakan bersamaan.
        $penomoran = PenomoranSurat::query()
            ->where('kategori_surat_id', $kategoriSuratId)
            ->where('tahun', $tahun)
            ->lockForUpdate()
            ->firstOrFail();

        $nomorUrut = $penomoran->nomor_terakhir + 1;

        $penomoran->update([
            'nomor_terakhir' => $nomorUrut,
        ]);

        $bulanRomawi = [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
        ];

        if (! isset($bulanRomawi[$bulan])) {
            throw new RuntimeException('Bulan surat tidak valid.');
        }

        $nomorSurat = sprintf(
            '%03d/%s/%s/%d',
            $nomorUrut,
            $kategori->kode_nomor,
            $bulanRomawi[$bulan],
            $tahun
        );

        return [
            'nomor_urut' => $nomorUrut,
            'nomor_surat' => $nomorSurat,
            'tahun_nomor' => $tahun,
        ];
    }
}
