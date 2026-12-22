<?php

namespace App\Support\Rekap;

use App\Models\KategoriSurat;
use App\Models\Surat;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Menyediakan agregasi database bersama untuk halaman Rekapitulasi Surat.
 *
 * Scope selalu mencakup seluruh surat desa, mengecualikan status dibatalkan,
 * dan membaca seluruh kategori dari master database sesuai keputusan M22.
 */
class RekapData
{
    /** @var int Jumlah warna statis sebelum fallback HSL dipakai. */
    private const STATIC_COLOR_COUNT = 20;

    /** @var array<string, string> Pemetaan key lama ke nama master untuk kompatibilitas URL. */
    private const LEGACY_CATEGORY_NAMES = [
        'kematian' => 'Surat Kematian',
        'kelahiran' => 'Surat Kelahiran',
        'keterangan_umum' => 'Surat Keterangan Umum',
        'pindah' => 'Surat Pindah',
    ];

    /** @var array<int, string> Label bulan Bahasa Indonesia. */
    private const MONTH_LABELS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    /** @return Collection<int, KategoriSurat> Kategori master terurut berdasarkan ID. */
    public function categories(): Collection
    {
        return KategoriSurat::query()->orderBy('id_kategori_surat')->get();
    }

    /**
     * Mengambil seluruh paket data rekap yang diperlukan controller halaman.
     * Filter lama kategori/tanggal dan filter periode baru digabung sebagai irisan.
     *
     * @param  array<string, mixed>  $filters  Filter yang telah divalidasi request.
     * @return array<string, mixed> Data agregat siap dikirim ke view.
     */
    public function all(array $filters): array
    {
        // Filter string dinormalisasi Form Request; fallback ini menjaga kontrak
        // service untuk pemanggil internal/test yang mengirim array parsial.
        $filters = array_merge(['kategori' => 'semua', 'periode' => 'semua', 'persentase' => 'semua'], $filters);
        $filters['kategori'] = $this->resolveCategory($filters['kategori']);
        $categories = $this->categories();
        $globalFilters = $this->globalFilters($filters);
        $globalPeriod = $this->globalPeriod($filters);
        $globalRows = $this->rows($globalFilters, $globalPeriod, $categories);
        $total = $globalRows->sum('jumlah');
        $period = $this->periodRange($filters);
        $detail = $this->rows($globalFilters, $period, $categories, $filters['persentase']);
        $selectedYear = $this->selectedYear($filters);

        return [
            'categories' => $categories,
            'detail' => $detail,
            'donutSegments' => $this->donutSegments($categories, $globalRows, $total),
            'total' => $total,
            'monthly' => $this->monthly($selectedYear, $globalFilters, $globalPeriod),
            'years' => $this->years(),
            'period' => $period,
            'warga' => $this->countWithWarga($globalFilters, $globalPeriod),
            'selectedYear' => $selectedYear,
            'yearHint' => $this->yearHint($filters, $selectedYear),
            'change' => $this->change($globalFilters, $globalPeriod, $total),
        ];
    }

    /**
     * Menghasilkan detail seluruh kategori master melalui satu query GROUP BY database.
     *
     * @param  array<string, mixed>  $filters  Filter kategori, tanggal, periode, persentase.
     * @param  array{start: Carbon, end: Carbon}  $period  Rentang periode efektif.
     * @return Collection<int, array{key: string, label: string, jumlah: int, persentase: float}>
     */
    public function detail(array $filters, array $period): Collection
    {
        return $this->rows($this->globalFilters($filters), $period, $this->categories(), (string) ($filters['persentase'] ?? 'semua'));
    }

    /**
     * Mengagregasi jumlah surat per bulan berdasarkan waktu pembuatan record.
     * Surat yang dibatalkan tetap dikecualikan melalui baseQuery().
     *
     * @param  int  $year  Tahun kalender yang dipilih.
     * @return Collection<int, array{month: int, label: string, jumlah: int}>
     */
    public function monthly(int $year, array $filters = [], ?array $period = null): Collection
    {
        $period ??= $this->globalPeriod($filters);
        $counts = $this->baseQuery($filters, $period)
            ->whereBetween('tanggal_surat', [sprintf('%04d-01-01', $year), sprintf('%04d-12-31', $year)])
            ->selectRaw('MONTH(tanggal_surat) AS month_number, COUNT(*) AS total')
            ->groupByRaw('MONTH(tanggal_surat)')
            ->pluck('total', 'month_number');
        $max = (int) $counts->max();

        return collect(range(1, 12))->map(fn (int $month): array => [
            'month' => $month,
            'label' => self::MONTH_LABELS[$month - 1],
            'jumlah' => (int) $counts->get($month, 0),
            'tinggi' => $max > 0 && (int) $counts->get($month, 0) === $max,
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
            ->whereNotNull('tanggal_surat')
            ->selectRaw('YEAR(tanggal_surat) AS year_number')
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

    /** @param array<string, mixed> $filters @return int Tahun grafik efektif. */
    public function selectedYear(array $filters): int
    {
        if (($filters['tahun'] ?? '') !== '') {
            return (int) $filters['tahun'];
        }
        $date = $filters['tanggal_selesai'] ?? $filters['tanggal_mulai'] ?? null;

        return $date ? (int) Carbon::parse($date)->year : (int) now('Asia/Jakarta')->year;
    }

    /** @param array<string, mixed> $filters @param int $year @return string|null */
    public function yearHint(array $filters, int $year): ?string
    {
        if (($filters['tahun'] ?? '') === '') {
            return null;
        }
        foreach (['tanggal_mulai', 'tanggal_selesai'] as $field) {
            if (($filters[$field] ?? '') !== '' && Carbon::parse($filters[$field])->year !== $year) {
                return "Rentang tanggal di luar tahun {$year}";
            }
        }

        return null;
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

        $query->whereBetween('tanggal_surat', [$period['start'], $period['end']]);

        if (($filters['kategori'] ?? 'semua') !== 'semua') {
            $query->where('kategori_surat_id', (int) $filters['kategori']);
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

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    private function globalFilters(array $filters): array
    {
        return [
            'kategori' => $filters['kategori'] ?? 'semua',
            'tanggal_mulai' => $filters['tanggal_mulai'] ?? '',
            'tanggal_selesai' => $filters['tanggal_selesai'] ?? '',
        ];
    }

    /** @param array<string, mixed> $filters @return array{start: Carbon, end: Carbon} */
    private function globalPeriod(array $filters): array
    {
        return $this->periodRange(array_merge($filters, ['periode' => 'semua']));
    }

    /** @param mixed $value @return int|string */
    private function resolveCategory(mixed $value): int|string
    {
        if ($value === null || $value === '' || $value === 'semua') {
            return 'semua';
        }
        if (is_string($value) && isset(self::LEGACY_CATEGORY_NAMES[$value])) {
            $id = KategoriSurat::query()->where('nama_kategori', self::LEGACY_CATEGORY_NAMES[$value])->value('id_kategori_surat');

            return $id ? (int) $id : 'semua';
        }
        if (is_numeric($value) && KategoriSurat::query()->whereKey((int) $value)->exists()) {
            return (int) $value;
        }

        return 'semua';
    }

    /** @param array<string, mixed> $filters @param array{start: Carbon, end: Carbon} $period @param Collection<int, KategoriSurat> $categories @param string $percentageFilter @return Collection<int, array<string, mixed>> */
    private function rows(array $filters, array $period, Collection $categories, string $percentageFilter = 'semua'): Collection
    {
        $counts = $this->baseQuery($filters, $period)
            ->selectRaw('kategori_surat_id, COUNT(*) AS total')->groupBy('kategori_surat_id')
            ->pluck('total', 'kategori_surat_id')->map(fn (mixed $value): int => (int) $value);
        $rows = $categories->map(fn (KategoriSurat $category): array => [
            'key' => (string) $category->getKey(), 'id' => $category->getKey(), 'label' => $category->nama_kategori,
            'jumlah' => $counts->get($category->getKey(), 0), 'persentase' => 0.0,
        ]);
        $total = $rows->sum('jumlah');

        return $rows->map(function (array $row) use ($total): array {
            $row['persentase'] = $total > 0 ? round(($row['jumlah'] / $total) * 100, 2) : 0.0;

            return $row;
        })->filter(fn (array $row): bool => $this->matchesPercentage($row['persentase'], $percentageFilter))->values();
    }

    /**
     * Membentuk segmen donut dari urutan kategori master, bukan dari data filter.
     * Dengan begitu warna kategori tidak berubah ketika jumlah/periode surat berubah.
     *
     * @param  Collection<int, KategoriSurat>  $categories  Kategori terurut berdasarkan ID.
     * @param  Collection<int, array<string, mixed>>  $rows  Jumlah global per kategori.
     * @param  int  $total  Total surat untuk menghitung panjang segmen.
     * @return Collection<int, array<string, mixed>> Segmen donut dengan offset kumulatif.
     */
    private function donutSegments(Collection $categories, Collection $rows, int $total): Collection
    {
        $offset = 0.0;

        return $categories->map(function (KategoriSurat $category, int $index) use ($rows, $total, &$offset): array {
            $row = $rows->firstWhere('id', $category->getKey());
            $jumlah = (int) ($row['jumlah'] ?? 0);
            $percentage = $total > 0 ? ($jumlah / $total) * 100 : 0.0;
            $segment = [
                'id' => $category->getKey(),
                'label' => $category->nama_kategori,
                'jumlah' => $jumlah,
                'colorIndex' => $index,
                'hue' => $this->dynamicHue($index),
                'percentage' => round($percentage, 4),
                'offset' => round(-$offset, 4),
            ];
            $offset += $percentage;

            return $segment;
        });
    }

    /**
     * Menghasilkan hue deterministik untuk kategori setelah palet statis habis.
     * Golden-angle spacing menghindari warna berdekatan selama jumlah kategori bertambah.
     *
     * @param  int  $index  Index kategori mulai dari nol.
     * @return int Hue HSL dalam rentang 0 sampai 359.
     */
    private function dynamicHue(int $index): int
    {
        return (int) fmod(($index - self::STATIC_COLOR_COUNT) * 137.508, 360);
    }

    /** @param array<string, mixed> $filters @param array{start: Carbon, end: Carbon} $period @param int $total @return float */
    private function change(array $filters, array $period, int $total): float
    {
        if (($filters['tanggal_mulai'] ?? '') === '' && ($filters['tanggal_selesai'] ?? '') === '') {
            return 0.0;
        }
        $days = $period['start']->diffInDays($period['end']) + 1;
        $previous = ['start' => $period['start']->copy()->subDays($days), 'end' => $period['start']->copy()->subDay()->endOfDay()];
        $previousTotal = $this->baseQuery($filters, $previous)->count();

        return $previousTotal > 0 ? round((($total - $previousTotal) / $previousTotal) * 100, 2) : ($total > 0 ? 100.0 : 0.0);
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
