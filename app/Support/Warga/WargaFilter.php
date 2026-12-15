<?php

namespace App\Support\Warga;

use App\Models\Warga;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Menjadi satu sumber query warga untuk halaman, preview count, dan XLSX.
 * Periode mengikuti created_at karena belum ada tanggal pencatatan bisnis.
 */
class WargaFilter
{
    /**
     * Menerapkan filter halaman Data Warga, termasuk pencarian yang sudah ada.
     *
     * @param  Builder<Warga>  $query  Query warga yang akan difilter.
     * @param  array<string, mixed>  $filters  Filter q dan status.
     * @return Builder<Warga>
     */
    public static function applyPage(Builder $query, array $filters): Builder
    {
        $status = $filters['status'] ?? null;
        $term = $filters['q'] ?? null;

        self::applyStatus($query, $status);

        if ($term !== null && $term !== '') {
            $escaped = addcslashes((string) $term, '%_\\');

            $query->where(function (Builder $query) use ($escaped, $term): void {
                if (ctype_digit((string) $term)) {
                    $query->where('nik', 'like', "%{$escaped}%");

                    return;
                }

                $query->where('nama_lengkap', 'like', "%{$escaped}%")
                    ->orWhere('alamat', 'like', "%{$escaped}%");
            });
        }

        return $query;
    }

    /**
     * Menerapkan filter modal export berdasarkan status dan periode created_at.
     *
     * @param  Builder<Warga>  $query  Query warga yang akan difilter.
     * @param  array<string, mixed>  $filters  Filter tanggal dan status tervalidasi.
     * @return Builder<Warga>
     */
    public static function applyExport(Builder $query, array $filters): Builder
    {
        self::applyStatus($query, $filters['status'] ?? null);

        if (! empty($filters['tanggal_mulai'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['tanggal_mulai'])->startOfDay());
        }

        if (! empty($filters['tanggal_selesai'])) {
            $query->where('created_at', '<=', Carbon::parse($filters['tanggal_selesai'])->endOfDay());
        }

        return $query;
    }

    /**
     * Menerapkan status tanpa mempercayai nilai boolean dari frontend.
     *
     * @param  Builder<Warga>  $query  Query warga.
     * @param  mixed  $status  Status hasil validasi.
     */
    private static function applyStatus(Builder $query, mixed $status): void
    {
        if ($status === 'aktif' || $status === 'nonaktif') {
            $query->where('is_active', $status === 'aktif');
        }
    }
}
