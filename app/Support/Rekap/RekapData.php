<?php

namespace App\Support\Rekap;

use App\Models\Surat;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Menyediakan agregasi database bersama untuk halaman Rekapitulasi Surat.
 *
 * Scope selalu mencakup seluruh surat desa, mengecualikan status dibatalkan,
 * dan membatasi kategori pada empat key resmi sesuai alur-sistem.md bagian 6.
 */
class RekapData
{
    /** @var array<string, string> */
    public const CATEGORIES = [
        'kematian' => 'Surat Kematian',
        'kelahiran' => 'Surat Kelahiran',
        'keterangan_umum' => 'Surat Keterangan Umum',
        'pindah' => 'Surat Pindah',
    ];

    /** @var array<string, string> */
    public const CATEGORY_LABELS = [
        'kematian' => 'Kematian',
        'kelahiran' => 'Kelahiran',
        'keterangan_umum' => 'Keterangan Umum',
        'pindah' => 'Pindah',
    ];

    /**
     * Mengambil seluruh paket data rekap yang diperlukan controller halaman.
     * Filter lama kategori/tanggal dan filter periode baru digabung sebagai irisan.
     *
     * @param  array<string, mixed>  $filters  Filter yang telah divalidasi request.
     * @return array<string, mixed> Data agregat siap dikirim ke view.
     */
    public function all(array $filters): array
    {
        // Nilai kosong dari form dianggap sebagai pilihan "semua" agar filter
        // detail tetap konsisten walaupun parameter tidak dikirim dari URL.
        $filters = array_merge([
            'periode' => 'semua',
            'persentase' => 'semua',
        ], $filters);
        $period = $this->periodRange($filters);
        // Total statistik harus berasal dari seluruh kategori pada scope waktu/kategori.
        // Filter persentase hanya menyaring baris detail, bukan mengubah total surat.
        $detail = $this->detail($filters, $period);
        $total = $this->detail(array_merge($filters, ['persentase' => 'semua']), $period)->sum('jumlah');

        return [
            'detail' => $detail,
            'total' => $total,
            'monthly' => $this->monthly((int) ($filters['tahun'] ?? now('Asia/Jakarta')->year)),
            'years' => $this->years(),
            'period' => $period,
            'warga' => $this->countWithWarga($filters, $period),
        ];
    }

    /**
     * Menghasilkan detail empat kategori melalui satu query GROUP BY database.
     *
     * @param  array<string, mixed>  $filters  Filter kategori, tanggal, periode, persentase.
     * @param  array{start: Carbon, end: Carbon}  $period  Rentang periode efektif.
     * @return Collection<int, array{key: string, label: string, jumlah: int, persentase: float}>
     */
    public function detail(array $filters, array $period): Collection
    {
        $counts = $this->baseQuery($filters, $period)
            ->join('tbmaster_kategori_surat', 'tbtr_surat.kategori_surat_id', '=', 'tbmaster_kategori_surat.id_kategori_surat')
            ->whereIn('tbmaster_kategori_surat.nama_kategori', array_values(self::CATEGORIES))
            ->selectRaw('tbmaster_kategori_surat.nama_kategori, COUNT(*) AS total')
            ->groupBy('tbmaster_kategori_surat.nama_kategori')
            ->pluck('total', 'nama_kategori')
            ->map(static fn (mixed $value): int => (int) $value);

        $rows = collect(self::CATEGORIES)->map(function (string $name, string $key) use ($counts): array {
            return [
                'key' => $key,
                'label' => self::CATEGORY_LABELS[$key],
                'jumlah' => $counts->get($name, 0),
                'persentase' => 0.0,
            ];
        })->values();

        $total = $rows->sum('jumlah');

        return $rows->map(function (array $row) use ($total): array {
            $row['persentase'] = $total > 0 ? round(($row['jumlah'] / $total) * 100, 2) : 0.0;

            return $row;
        })->filter(fn (array $row): bool => $this->matchesPercentage($row['persentase'], $filters['persentase'] ?? 'semua'))->values();
    }

    /**
     * Mengagregasi jumlah surat per bulan berdasarkan waktu pembuatan record.
     * Surat yang dibatalkan tetap dikecualikan melalui baseQuery().
     *
     * @param  int  $year  Tahun kalender yang dipilih.
     * @return Collection<int, array{month: int, label: string, jumlah: int}>
     */
    public function monthly(int $year): Collection
    {
        $counts = $this->baseQuery([], [
            'start' => Carbon::create(1970, 1, 1, 0, 0, 0, 'Asia/Jakarta'),
            'end' => Carbon::now('Asia/Jakarta')->endOfDay(),
        ])
            // created_at disimpan sebagai waktu database; batas string mencegah
            // konversi timezone menggeser record ke tahun sebelumnya/berikutnya.
            ->whereBetween('tbtr_surat.created_at', [
                sprintf('%04d-01-01 00:00:00', $year),
                sprintf('%04d-12-31 23:59:59', $year),
            ])
            ->selectRaw('MONTH(tbtr_surat.created_at) AS month_number, COUNT(*) AS total')
            ->groupByRaw('MONTH(tbtr_surat.created_at)')
            ->pluck('total', 'month_number');

        return collect(range(1, 12))->map(fn (int $month): array => [
            'month' => $month,
            'label' => Carbon::create($year, $month, 1)->locale('id')->translatedFormat('M'),
            'jumlah' => (int) $counts->get($month, 0),
        ]);
    }

    /**
     * Mengambil tahun nyata dari arsip dan memastikan tahun berjalan selalu tersedia.
     *
     * @return Collection<int, int> Tahun terurut menaik.
     */
    public function years(): Collection
    {
        $current = (int) now('Asia/Jakarta')->year;
        $years = Surat::query()
            ->where('status', '!=', 'dibatalkan')
            ->whereNotNull('created_at')
            ->selectRaw('YEAR(created_at) AS year_number')
            ->distinct()
            ->pluck('year_number')
            ->map(fn ($year): int => (int) $year);

        return $years->push($current)->unique()->sort()->values();
    }

    /**
     * Memetakan filter periode ke rentang waktu zona Asia/Jakarta.
     *
     * @param  array<string, mixed>  $filters  Filter tanggal lama dan periode baru.
     * @return array{start: Carbon, end: Carbon} Rentang tanggal efektif.
     */
    public function periodRange(array $filters): array
    {
        $timezone = 'Asia/Jakarta';
        $now = Carbon::now($timezone);
        $period = $filters['periode'] ?? 'semua';

        $range = match ($period) {
            'bulan_ini' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'tiga_bulan' => [$now->copy()->subMonths(2)->startOfMonth(), $now->copy()->endOfMonth()],
            'tahun_ini' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            default => [Carbon::create(1970, 1, 1, 0, 0, 0, $timezone), $now->copy()->endOfDay()],
        };

        if (($filters['tanggal_mulai'] ?? '') !== '') {
            $range[0] = Carbon::parse($filters['tanggal_mulai'], $timezone)->startOfDay()->max($range[0]);
        }

        if (($filters['tanggal_selesai'] ?? '') !== '') {
            $range[1] = Carbon::parse($filters['tanggal_selesai'], $timezone)->endOfDay()->min($range[1]);
        }

        return ['start' => $range[0], 'end' => $range[1]];
    }

    /**
     * Membuat builder surat resmi dengan status dibatalkan dikecualikan.
     *
     * @param  array<string, mixed>  $filters  Filter kategori dan tanggal.
     * @param  array{start: Carbon, end: Carbon}  $period  Rentang periode.
     * @return Builder<Surat> Builder yang belum dieksekusi.
     */
    private function baseQuery(array $filters, array $period): Builder
    {
        $query = Surat::query()
            ->where('status', '!=', 'dibatalkan');

        if (isset($filters['tahun']) && $filters['tahun'] !== '') {
            // Filter tahun mengikuti created_at agar sama dengan grafik bulanan.
            $query->whereBetween('tbtr_surat.created_at', [
                sprintf('%04d-01-01 00:00:00', (int) $filters['tahun']),
                sprintf('%04d-12-31 23:59:59', (int) $filters['tahun']),
            ]);
        } else {
            // Filter tanggal lama tetap memakai tanggal surat sesuai kebutuhan arsip.
            $query->whereBetween('tanggal_surat', [$period['start'], $period['end']]);
        }

        if (($filters['kategori'] ?? '') !== '') {
            $query->whereHas('kategoriSurat', fn (Builder $category): Builder => $category->where('nama_kategori', self::CATEGORIES[$filters['kategori']]));
        }

        return $query;
    }

    /**
     * Menghitung surat yang memiliki warga untuk kartu statistik lama.
     *
     * @param  array<string, mixed>  $filters  Filter halaman.
     * @param  array{start: Carbon, end: Carbon}  $period  Rentang periode.
     * @return int Jumlah surat dengan warga.
     */
    private function countWithWarga(array $filters, array $period): int
    {
        return $this->baseQuery($filters, $period)->whereNotNull('warga_id')->count();
    }

    /**
     * Memeriksa apakah persentase masuk rentang filter yang dipilih.
     *
     * @param  float  $percentage  Persentase kategori dari total hasil filter.
     * @param  string  $filter  Key filter persentase.
     * @return bool True jika baris ditampilkan.
     */
    private function matchesPercentage(float $percentage, string $filter): bool
    {
        return match ($filter) {
            'tinggi' => $percentage > 20,
            'sedang' => $percentage >= 10 && $percentage <= 20,
            'rendah' => $percentage < 10,
            default => true,
        };
    }
}
