<?php

namespace Tests\Feature\Warga;

use App\Models\ActivityLog;
use App\Models\Desa;
use App\Models\User;
use App\Models\Warga;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Menguji akses, filter periode/status, count, download, dan audit export warga.
 */
class WargaExportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Guest tidak boleh mengakses count maupun file export.
     */
    public function test_guest_is_redirected_from_export_endpoints(): void
    {
        $this->get(route('warga.export.count'))->assertRedirect(route('login'));
        $this->get(route('warga.export'))->assertRedirect(route('login'));
    }

    /**
     * Count dan XLSX memakai periode/status yang sama, lalu download dicatat aman.
     */
    public function test_authenticated_user_can_preview_and_download_filtered_export(): void
    {
        $user = User::factory()->operator()->create();
        $desa = Desa::factory()->create();
        $included = Warga::factory()->create([
            'desa_id' => $desa,
            'create_by' => $user,
            'is_active' => true,
            'created_at' => Carbon::parse('2026-01-15'),
            'nama_lengkap' => 'Warga Terpilih',
        ]);
        Warga::factory()->inactive()->create([
            'desa_id' => $desa,
            'create_by' => $user,
            'created_at' => Carbon::parse('2026-01-15'),
        ]);
        Warga::factory()->create([
            'desa_id' => $desa,
            'create_by' => $user,
            'created_at' => Carbon::parse('2025-01-15'),
        ]);

        $filters = [
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-01-31',
            'status' => 'aktif',
        ];

        $this->actingAs($user)
            ->getJson(route('warga.export.count', $filters))
            ->assertOk()
            ->assertJson(['count' => 1]);

        $this->actingAs($user)
            ->get(route('warga.export', $filters))
            ->assertOk()
            ->assertHeader('content-disposition');

        $this->assertDatabaseHas('tblog_activity_logs', [
            'activity' => 'EXPORT',
            'module' => 'warga',
            'record_id' => null,
        ]);
        $this->assertStringNotContainsString($included->nik, ActivityLog::latest('id_activity_log')->value('description'));
    }

    /**
     * Backend menolak periode terbalik dan status yang tidak dikenal.
     */
    public function test_export_filters_are_validated_in_indonesian(): void
    {
        $user = User::factory()->operator()->create();

        $this->actingAs($user)
            ->get(route('warga.export.count', [
                'tanggal_mulai' => '2026-02-01',
                'tanggal_selesai' => '2026-01-01',
                'status' => 'lainnya',
            ]))
            ->assertInvalid(['tanggal_selesai', 'status']);
    }
}
