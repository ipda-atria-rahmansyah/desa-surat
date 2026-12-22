<?php

namespace Tests\Feature\Rekap;

use App\Models\KategoriSurat;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use App\Support\Rekap\RekapData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapitulasiSuratPageTest extends TestCase
{
    use RefreshDatabase;

    /** Tamu diarahkan ke login dan pengguna login dapat membuka rekap. */
    public function test_rekap_requires_authentication_and_is_available_to_both_roles(): void
    {
        $this->get(route('rekap.index'))->assertRedirect(route('login'));

        foreach (['admin', 'operator'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('rekap.index'))
                ->assertOk()
                ->assertSee('Rekapitulasi Surat');
        }
    }

    /** Agregasi memakai empat kategori, mengisi dua belas bulan, dan mengecualikan pembatalan. */
    public function test_rekap_uses_official_categories_twelve_months_and_excludes_cancelled_letters(): void
    {
        $user = User::factory()->operator()->create();
        $year = now('Asia/Jakarta')->year;

        Surat::factory()->kategoriResmi('Surat Kematian')->dibuatOleh($user)->create(['tanggal_surat' => "$year-01-10"]);
        Surat::factory()->kategoriResmi('Surat Kelahiran')->dibuatOleh($user)->create(['tanggal_surat' => "$year-02-10"]);
        Surat::factory()->kategoriResmi('Surat Keterangan Umum')->dibuatOleh($user)->create(['tanggal_surat' => "$year-03-10"]);
        Surat::factory()->kategoriResmi('Surat Pindah')->dibuatOleh($user)->create(['tanggal_surat' => "$year-04-10"]);
        Surat::factory()->kategoriResmi('Surat Pindah')->dibuatOleh($user)->create(['tanggal_surat' => "$year-05-10", 'status' => 'dibatalkan']);

        $data = app(RekapData::class)->all(['tahun' => $year, 'periode' => 'semua', 'persentase' => 'semua']);

        $this->assertCount(4, $data['detail']);
        $this->assertCount(12, $data['monthly']);
        $this->assertSame(0, $data['monthly'][5]['jumlah']);
        $this->assertSame(4, $data['total']);
    }

    /** Grafik bulanan memakai created_at, membaca tahun lintas tanggal surat, dan mengabaikan pembatalan. */
    public function test_monthly_recap_uses_created_at_year_and_excludes_cancelled_letters(): void
    {
        $user = User::factory()->operator()->create();
        $year = now('Asia/Jakarta')->year;

        Surat::factory()->kategoriResmi('Surat Kematian')->dibuatOleh($user)->create([
            'tanggal_surat' => ($year - 1).'-12-31',
            'created_at' => "$year-02-10 08:00:00",
        ]);
        Surat::factory()->kategoriResmi('Surat Kelahiran')->dibuatOleh($user)->create([
            'tanggal_surat' => "$year-01-01",
            'created_at' => "$year-02-11 08:00:00",
            'status' => 'dibatalkan',
        ]);

        $data = app(RekapData::class)->monthly($year);

        $this->assertSame(1, $data->firstWhere('month', 2)['jumlah']);
        $this->assertSame(0, $data->firstWhere('month', 1)['jumlah']);
        $this->assertContains($year, app(RekapData::class)->years()->all());
    }

    /** Tahun pada created_at tetap tepat saat memilih tahun lama maupun tahun di antaranya. */
    public function test_monthly_year_filter_keeps_database_year_without_timezone_shift(): void
    {
        $user = User::factory()->operator()->create();

        foreach ([2024, 2025, 2026] as $year) {
            Surat::factory()->kategoriResmi('Surat Kematian')->dibuatOleh($user)->create([
                'created_at' => "$year-06-15 12:00:00",
                'tanggal_surat' => "$year-06-15",
            ]);
        }

        $service = app(RekapData::class);

        foreach ([2024, 2025, 2026] as $year) {
            $this->assertSame(1, $service->monthly($year)->firstWhere('month', 6)['jumlah']);
        }
    }

    /** Halaman dapat dirender setelah grafik bulanan memakai baris agregat berbentuk array. */
    public function test_rekap_page_renders_monthly_aggregate_rows_without_escaping_arrays(): void
    {
        $user = User::factory()->operator()->create();
        $year = now('Asia/Jakarta')->year;

        Surat::factory()->kategoriResmi('Surat Kematian')->dibuatOleh($user)->create([
            'tanggal_surat' => "$year-01-10",
        ]);

        $this->actingAs($user)
            ->get(route('rekap.index', ['tahun' => $year, 'periode' => 'semua', 'persentase' => 'semua']))
            ->assertOk()
            ->assertSee('Grafik Surat per Bulan')
            ->assertSee('1');
    }

    /** Warna donut mengikuti index kategori master dan tetap sama setelah filter diterapkan. */
    public function test_rekap_donut_colors_are_stable_by_category_index(): void
    {
        $user = User::factory()->operator()->create();
        $year = now('Asia/Jakarta')->year;

        foreach (range(1, 21) as $index) {
            KategoriSurat::factory()->create([
                'nama_kategori' => "Kategori {$index}",
                'kode_nomor' => "KAT{$index}",
            ]);
        }

        $service = app(RekapData::class);
        $all = $service->all(['tahun' => $year, 'periode' => 'semua', 'persentase' => 'semua']);
        $filtered = $service->all(['tahun' => $year, 'kategori' => '1', 'periode' => 'semua', 'persentase' => 'semua']);

        $this->assertSame(0, $all['donutSegments']->first()['colorIndex']);
        $this->assertSame(20, $all['donutSegments']->last()['colorIndex']);
        $this->assertSame(
            $all['donutSegments']->pluck('colorIndex')->all(),
            $filtered['donutSegments']->pluck('colorIndex')->all(),
        );
    }

    /** Filter tahun, periode, persentase, dan kondisi total nol diproses server-side. */
    public function test_rekap_filters_year_period_and_percentage_boundaries(): void
    {
        $user = User::factory()->operator()->create();
        $year = now('Asia/Jakarta')->year;
        $date = "$year-05-10";

        foreach (range(1, 5) as $index) {
            Surat::factory()->kategoriResmi($index === 1 ? 'Surat Kematian' : 'Surat Kelahiran')
                ->dibuatOleh($user)
                ->create(['tanggal_surat' => $date]);
        }

        $service = app(RekapData::class);
        $data = $service->all(['tahun' => $year, 'periode' => 'bulan_ini', 'persentase' => 'tinggi']);
        $this->assertCount(0, $data['detail']);

        $empty = $service->all(['tahun' => $year, 'periode' => 'tahun_ini', 'persentase' => 'semua', 'tanggal_mulai' => "$year-01-01", 'tanggal_selesai' => ($year - 1).'-12-31']);
        $this->assertSame(0, $empty['total']);
    }

    /** Angka kategori pada data agregat menjadi sumber yang sama untuk tabel dan grafik. */
    public function test_category_counts_are_single_source_for_detail_and_chart(): void
    {
        $user = User::factory()->operator()->create();
        $year = now('Asia/Jakarta')->year;
        Surat::factory()->kategoriResmi('Surat Kematian')->dibuatOleh($user)->create(['tanggal_surat' => "$year-01-10"]);

        $data = app(RekapData::class)->all(['tahun' => $year, 'periode' => 'semua', 'persentase' => 'semua']);

        $this->assertSame($data['total'], $data['detail']->sum('jumlah'));
        $this->assertSame(1, $data['detail']->firstWhere('key', 'kematian')['jumlah']);
    }

    /** Filter persentase tidak boleh membuat total statistik lebih kecil dari jumlah surat berbasis warga. */
    public function test_percentage_filter_does_not_create_negative_other_letters(): void
    {
        $user = User::factory()->operator()->create();
        $year = now('Asia/Jakarta')->year;

        Surat::factory()->kategoriResmi('Surat Kematian')->dibuatOleh($user)->create([
            'tanggal_surat' => "$year-01-10",
            'warga_id' => null,
        ]);

        $warga = Warga::factory()->create();
        Surat::factory()->kategoriResmi('Surat Kelahiran')->dibuatOleh($user)->create([
            'tanggal_surat' => "$year-01-11",
            'warga_id' => $warga->id,
        ]);

        $data = app(RekapData::class)->all([
            'tahun' => $year,
            'periode' => 'semua',
            'persentase' => 'tinggi',
        ]);

        $this->assertSame(2, $data['total']);
        $this->assertLessThanOrEqual($data['total'], $data['warga']);
    }

    /** Pilihan semua periode dan semua persentase menampilkan seluruh kategori pada rentang data. */
    public function test_detail_filters_all_period_and_percentage_return_all_categories(): void
    {
        $user = User::factory()->operator()->create();
        $year = now('Asia/Jakarta')->year;

        foreach (['Surat Kematian', 'Surat Kelahiran', 'Surat Keterangan Umum', 'Surat Pindah'] as $category) {
            Surat::factory()->kategoriResmi($category)->dibuatOleh($user)->create([
                'tanggal_surat' => "$year-01-10",
            ]);
        }

        $response = $this->actingAs($user)->get(route('rekap.index', [
            'tahun' => $year,
            'periode' => 'semua',
            'persentase' => 'semua',
        ]));

        $response->assertOk()
            ->assertSee('Semua Periode')
            ->assertSee('Semua Persentase')
            ->assertSee('Surat Kematian')
            ->assertSee('Surat Kelahiran')
            ->assertSee('Surat Keterangan Umum')
            ->assertSee('Surat Pindah');
    }

    /** Filter opsional yang hilang atau kosong tidak boleh meneruskan null ke agregasi. */
    public function test_rekap_page_accepts_missing_and_empty_optional_filters(): void
    {
        $user = User::factory()->operator()->create();
        $fields = ['kategori', 'tanggal_mulai', 'tanggal_selesai', 'tahun', 'periode', 'persentase'];

        $queries = [[]];
        foreach ($fields as $field) {
            $queries[] = [$field => ''];
            $queries[] = array_fill_keys(array_values(array_diff($fields, [$field])), '');
        }

        foreach ($queries as $query) {
            $this->actingAs($user)->get(route('rekap.index', $query))->assertOk();
        }
    }

    /** Ekspor CSV memakai kontrak filter yang sama saat URL bersih atau parameter kosong. */
    public function test_rekap_csv_accepts_missing_and_empty_optional_filters(): void
    {
        $user = User::factory()->operator()->create();

        foreach ([[], ['persentase' => ''], ['periode' => ''], ['kategori' => ''], ['tahun' => '']] as $query) {
            $this->actingAs($user)
                ->get(route('rekap.export', $query))
                ->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        }
    }

    /** Nilai filter yang tidak valid ditolak dengan validasi 422/redirect, bukan TypeError 500. */
    public function test_invalid_rekap_filters_do_not_produce_server_error(): void
    {
        $user = User::factory()->operator()->create();

        foreach ([
            ['persentase' => 'abc'],
            ['periode' => 'xyz'],
            ['tahun' => 'abcd'],
        ] as $query) {
            $this->actingAs($user)
                ->get(route('rekap.index', $query))
                ->assertRedirect();
        }

        $this->actingAs($user)->get(route('rekap.index', ['kategori' => '9999']))->assertOk();
    }
}
