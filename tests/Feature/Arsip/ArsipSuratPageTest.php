<?php

namespace Tests\Feature\Arsip;

use App\Models\ActivityLog;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArsipSuratPageTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(): User&Authenticatable
    {
        /** @var User&Authenticatable $user */
        $user = User::factory()->create();

        return $user;
    }

    /**
     * Tamu harus diarahkan ke login sebelum dapat membuka arsip.
     */
    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('arsip.index'))
            ->assertRedirect(route('login'));
    }

    /**
     * Operator login dapat melihat elemen utama arsip dan pagination enam data.
     */
    public function test_pengguna_login_melihat_tabel_arsip_dan_pagination(): void
    {
        $user = $this->buatUser();
        Surat::factory()->count(25)->create();

        $response = $this->actingAs($user)->get(route('arsip.index'));

        $response->assertOk()
            ->assertSee('Arsip Surat')
            ->assertSee('Lihat dan kelola arsip surat yang telah dibuat.')
            ->assertSee('Cari nomor, warga, atau jenis...')
            ->assertSee('Nomor Surat')
            ->assertSee('Tanggal Surat')
            ->assertSee('Nama Warga')
            ->assertSee('Jenis Surat')
            ->assertSee('Menampilkan 1')
            ->assertSee('25 data')
            ->assertSee('page=2', false);
    }

    /**
     * Data factory tampil di halaman pertama dan data lanjutan tampil di halaman kedua.
     */
    public function test_data_factory_tampil_di_halaman_pertama_dan_kedua(): void
    {
        $user = $this->buatUser();
        $first = Surat::factory()->create([
            'nomor_surat' => '001/DS/2026',
            'tanggal_surat' => '2026-01-01',
        ]);
        $secondPage = Surat::factory()->count(6)->create(['tanggal_surat' => '2026-02-01']);

        $this->actingAs($user)
            ->get(route('arsip.index'))
            ->assertSee($secondPage->last()->nomor_surat)
            ->assertDontSee($first->nomor_surat);

        $this->actingAs($user)
            ->get(route('arsip.index', ['page' => 2]))
            ->assertOk()
            ->assertSee($first->nomor_surat);
    }

    /**
     * Pencarian menemukan nomor, nama warga, dan jenis surat yang sesuai.
     */
    public function test_filter_pencarian_menggunakan_nomor_nama_dan_jenis_surat(): void
    {
        $user = $this->buatUser();
        $warga = Warga::factory()->create(['nama_lengkap' => 'Warga Arsip Terpilih']);
        $kategori = KategoriSurat::factory()->create();
        $jenis = JenisSurat::factory()->create([
            'kategori_surat_id' => $kategori->getKey(),
            'nama_jenis' => 'Surat Khusus Arsip',
        ]);
        $surat = Surat::factory()->untukWarga($warga)->create([
            'kategori_surat_id' => $kategori->getKey(),
            'jenis_surat_id' => $jenis->getKey(),
            'nomor_surat' => 'KHUSUS/DS/2026',
        ]);

        $this->actingAs($user)
            ->get(route('arsip.index', ['q' => 'KHUSUS/DS/2026']))
            ->assertSee($surat->nomor_surat);

        $this->actingAs($user)
            ->get(route('arsip.index', ['q' => 'Warga Arsip Terpilih']))
            ->assertSee($surat->nomor_surat);

        $this->actingAs($user)
            ->get(route('arsip.index', ['q' => 'Surat Khusus Arsip']))
            ->assertSee($surat->nomor_surat);
    }

    /**
     * Rentang tanggal hanya menampilkan surat yang berada di dalam periode.
     */
    public function test_filter_rentang_tanggal_membatasi_data(): void
    {
        $user = $this->buatUser();
        $inside = Surat::factory()->create(['tanggal_surat' => '2026-02-10']);
        $outside = Surat::factory()->create(['tanggal_surat' => '2026-03-10']);

        $this->actingAs($user)
            ->get(route('arsip.index', [
                'tanggal_mulai' => '2026-02-01',
                'tanggal_selesai' => '2026-02-28',
            ]))
            ->assertSee($inside->nomor_surat)
            ->assertDontSee($outside->nomor_surat);
    }

    /**
     * Input tanggal terbalik ditolak oleh Form Request dengan pesan Indonesia.
     */
    public function test_filter_menolak_rentang_tanggal_tidak_valid(): void
    {
        $this->actingAs($this->buatUser())
            ->get(route('arsip.index', [
                'tanggal_mulai' => '2026-03-01',
                'tanggal_selesai' => '2026-02-01',
            ]))
            ->assertSessionHasErrors('tanggal_selesai');
    }

    /**
     * Karakter wildcard diperlakukan sebagai wildcard SQL yang valid.
     */
    public function test_filter_menghindari_wildcard_like(): void
    {
        $user = $this->buatUser();
        Surat::factory()->create(['nomor_surat' => 'A%1/DS/2026']);
        Surat::factory()->create(['nomor_surat' => 'A991/DS/2026']);

        $this->actingAs($user)
            ->get(route('arsip.index', ['q' => 'A%1']))
            ->assertOk();
    }

    /**
     * Pencarian teks biasa tidak menghasilkan sintaks ESCAPE yang ditolak MariaDB.
     */
    public function test_filter_teks_biasa_berhasil_di_mariadb(): void
    {
        $user = $this->buatUser();
        $surat = Surat::factory()->create(['nomor_surat' => 'JANE/DS/2026']);

        $this->actingAs($user)
            ->get(route('arsip.index', ['q' => 'Jane']))
            ->assertOk()
            ->assertSee($surat->nomor_surat)
            ->assertSee('Menampilkan 1')
            ->assertSee('dari')
            ->assertSee('1 data');
    }

    /**
     * Modal Arsip menampilkan tombol pembatalan dan modal alasan secara bersama.
     */
    public function test_arsip_menampilkan_modal_pembatalan_dan_alasan(): void
    {
        $user = $this->buatUser();
        $surat = Surat::factory()->dibuatOleh($user)->create([
            'nomor_surat' => '001/DS/2026',
        ]);

        $this->actingAs($user)
            ->get(route('arsip.index'))
            ->assertOk()
            ->assertSee('id="batalkanSuratModal"', false)
            ->assertSee('data-cancel-url="'.route('surat.cancel', $surat->id_surat).'"', false)
            ->assertSee('data-cancel-number="001/DS/2026"', false)
            ->assertSee('maxlength="500"', false);
    }

    /**
     * Modal alasan menerima nomor, warga, dan alasan dari surat yang diklik.
     */
    public function test_modal_alasan_menampilkan_data_surat_yang_dibatalkan(): void
    {
        $user = $this->buatUser();
        $warga = Warga::factory()->create(['nama_lengkap' => 'Warga Surat Terpilih']);
        $surat = Surat::factory()->untukWarga($warga)->dibuatOleh($user)->create([
            'nomor_surat' => '002/DS/2026',
            'status' => 'dibatalkan',
        ]);
        ActivityLog::query()->create([
            'user_id' => $user->id,
            'activity' => 'CANCEL',
            'module' => 'surat',
            'record_id' => $surat->id_surat,
            'description' => 'Pembatalan surat: Data warga pada surat tidak sesuai.',
            'new_values' => ['alasan' => 'Data warga pada surat tidak sesuai.'],
        ]);

        $this->actingAs($user)
            ->get(route('arsip.index'))
            ->assertOk()
            ->assertSee('data-cancellation-number="002/DS/2026"', false)
            ->assertSee('data-cancellation-resident="Warga Surat Terpilih"', false)
            ->assertSee('data-cancellation-reason="Data warga pada surat tidak sesuai."', false)
            ->assertSee('data-view-cancellation-number', false)
            ->assertSee('data-view-cancellation-resident', false);
    }

    /**
     * Alasan di bawah 10 karakter ditolak sebelum status dan audit berubah.
     */
    public function test_pembatalan_menolak_alasan_terlalu_pendek(): void
    {
        $user = $this->buatUser();
        $surat = Surat::factory()->dibuatOleh($user)->create();

        $this->actingAs($user)
            ->post(route('surat.cancel', $surat->id_surat), ['alasan' => 'pendek'])
            ->assertSessionHasErrors('alasan', null, 'batalSurat');

        $this->assertSame('selesai', $surat->fresh()->status);
        $this->assertDatabaseMissing('tblog_activity_logs', [
            'record_id' => $surat->id_surat,
            'activity' => 'CANCEL',
        ]);
    }

    /**
     * Pembatalan valid mengubah status dan menyimpan alasan pada audit JSON.
     */
    public function test_pembatalan_valid_menyimpan_status_dan_alasan(): void
    {
        $user = $this->buatUser();
        $surat = Surat::factory()->dibuatOleh($user)->create();

        $this->actingAs($user)
            ->post(route('surat.cancel', $surat->id_surat), [
                'alasan' => 'Data surat perlu diperbaiki.',
                'source' => 'arsip',
            ])
            ->assertRedirect(route('arsip.index'))
            ->assertSessionHas('success', 'Surat berhasil dibatalkan.');

        $this->assertSame('dibatalkan', $surat->fresh()->status);

        $log = ActivityLog::query()
            ->where('record_id', $surat->id_surat)
            ->where('activity', 'CANCEL')
            ->firstOrFail();

        $this->assertSame('Data surat perlu diperbaiki.', $log->new_values['alasan']);
    }

    /**
     * Endpoint detail hanya mengembalikan data audit yang diperlukan modal.
     */
    public function test_endpoint_detail_pembatalan_mengembalikan_data_terbatas(): void
    {
        $user = $this->buatUser();
        $surat = Surat::factory()->untukWarga(Warga::factory()->create([
            'nama_lengkap' => 'Warga Detail Terpilih',
        ]))->dibuatOleh($user)->create(['status' => 'dibatalkan']);
        ActivityLog::query()->create([
            'user_id' => $user->id,
            'activity' => 'CANCEL',
            'module' => 'surat',
            'record_id' => $surat->id_surat,
            'description' => 'Audit pembatalan surat.',
            'new_values' => ['status' => 'dibatalkan', 'alasan' => 'Data surat perlu diperbaiki.'],
        ]);

        $this->actingAs($user)
            ->getJson(route('arsip.pembatalan', $surat->id_surat))
            ->assertOk()
            ->assertJsonPath('data.id_surat', $surat->id_surat)
            ->assertJsonPath('data.alasan', 'Data surat perlu diperbaiki.')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.nik');
    }

    /**
     * Endpoint memilih log CANCEL terbaru, bukan log aktivitas lain pada surat.
     */
    public function test_endpoint_detail_mengambil_log_cancel_terbaru(): void
    {
        $user = $this->buatUser();
        $surat = Surat::factory()->dibuatOleh($user)->create(['status' => 'dibatalkan']);

        ActivityLog::query()->create([
            'user_id' => $user->id,
            'activity' => 'UPDATE',
            'module' => 'surat',
            'record_id' => $surat->id_surat,
            'new_values' => ['alasan' => 'Bukan pembatalan.'],
        ]);
        ActivityLog::query()->create([
            'user_id' => $user->id,
            'activity' => 'CANCEL',
            'module' => 'surat',
            'record_id' => $surat->id_surat,
            'new_values' => ['status' => 'dibatalkan', 'alasan' => 'Alasan pembatalan terbaru.'],
        ]);

        $this->actingAs($user)
            ->getJson(route('arsip.pembatalan', $surat->id_surat))
            ->assertOk()
            ->assertJsonPath('data.alasan', 'Alasan pembatalan terbaru.');
    }

    /**
     * Surat lama tanpa audit pembatalan mendapat respons 422 yang aman.
     */
    public function test_endpoint_detail_pembatalan_aman_saat_log_tidak_tersedia(): void
    {
        $user = $this->buatUser();
        $surat = Surat::factory()->dibuatOleh($user)->create(['status' => 'dibatalkan']);

        $this->actingAs($user)
            ->getJson(route('arsip.pembatalan', $surat->id_surat))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Data pembatalan surat belum tersedia.');
    }

    /**
     * Operator lain tidak dapat membatalkan surat yang dibuat pengguna lain.
     */
    public function test_pembatalan_ditolak_untuk_pengguna_yang_bukan_pembuat(): void
    {
        $pemilik = $this->buatUser();
        $penggunaLain = $this->buatUser();
        $surat = Surat::factory()->dibuatOleh($pemilik)->create();

        $this->actingAs($penggunaLain)
            ->post(route('surat.cancel', $surat->id_surat), ['alasan' => 'Pembatalan tidak berwenang.'])
            ->assertForbidden();

        $this->assertSame('selesai', $surat->fresh()->status);
    }
}
