<?php

namespace Tests\Feature\Warga;

use App\Models\Desa;
use App\Models\User;
use App\Models\Warga;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Memastikan seluruh field form warga menolak input kosong dan strip-only.
 */
class WargaValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Menguji variasi kosong, spasi, dan strip pada setiap field wajib.
     *
     * @return void
     */
    public function test_store_rejects_empty_space_and_dash_only_values(): void
    {
        $user = User::factory()->operator()->create();
        $values = [null, '', '   ', '-', ' - ', '--', '—'];

        foreach (array_keys($this->validData()) as $field) {
            foreach ($values as $value) {
                $this->actingAs($user)
                    ->post(route('warga.store'), $this->validData([$field => $value]))
                    ->assertSessionHasErrors($field);
            }
        }

        $this->assertDatabaseCount('tbmaster_warga', 0);
    }

    /**
     * Memastikan strip di tengah dan spasi tepi dinormalisasi tanpa ditolak.
     *
     * @return void
     */
    public function test_store_accepts_internal_dash_and_trims_text(): void
    {
        $user = User::factory()->operator()->create();
        $desa = Desa::factory()->create();

        $this->actingAs($user)->post(route('warga.store'), $this->validData([
            'nama_lengkap' => '  Karang-Anyar  ',
            'alamat' => '  RT 01-02  ',
        ]))->assertRedirect(route('warga.index'));

        $this->assertDatabaseHas('tbmaster_warga', [
            'desa_id' => $desa->getKey(),
            'nama_lengkap' => 'Karang-Anyar',
            'alamat' => 'RT 01-02',
        ]);
    }

    /**
     * Menguji bahwa placeholder select dan nilai di luar opsi ditolak backend.
     *
     * @return void
     */
    public function test_store_rejects_invalid_select_values(): void
    {
        $user = User::factory()->operator()->create();

        foreach (['jenis_kelamin', 'kedusunan', 'shdk', 'agama', 'status_perkawinan', 'pendidikan_terakhir'] as $field) {
            $this->actingAs($user)
                ->post(route('warga.store'), $this->validData([$field => 'Pilihan Tidak Sah']))
                ->assertSessionHasErrors($field);
        }
    }

    /**
     * Mengembalikan payload lengkap yang sah untuk pengujian form warga.
     *
     * @param  array<string, mixed>  $overrides  Nilai yang akan diganti.
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'nik' => '3201010101010001',
            'no_kk' => '3201010101010002',
            'nama_lengkap' => 'Budi Santoso',
            'tempat_lahir' => 'Tasikmalaya',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Jl. Melati No. 12',
            'rt' => '001',
            'rw' => '002',
            'kedusunan' => 'Gunajaya',
            'shdk' => 'Kepala Keluarga',
            'agama' => 'Islam',
            'status_perkawinan' => 'Kawin',
            'pendidikan_terakhir' => 'SMA/Sederajat',
            'pekerjaan' => 'Petani',
            'nama_ibu' => 'Siti Aminah',
            'nama_ayah' => 'Joko Santoso',
        ], $overrides);
    }
}