<?php

namespace Tests\Feature\Pengaturan;

use App\Models\ActivityLog;
use App\Models\Pejabat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menguji perubahan status aktif pejabat penandatangan oleh Admin.
 */
class PengaturanPejabatStatusTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Admin dapat mengubah status kedua arah dan lebih dari satu pejabat aktif.
     */
    public function test_admin_can_toggle_pejabat_status_without_disabling_other_active_pejabat(): void
    {
        $admin = User::factory()->admin()->create();
        $aktif = Pejabat::factory()->aktif()->create();
        $nonaktif = Pejabat::factory()->nonaktif()->create();

        $this->actingAs($admin)
            ->post(route('settings.pejabat-penandatangan.toggle-status', $nonaktif))
            ->assertRedirect(route('settings.pejabat-penandatangan'))
            ->assertSessionHas('success', 'Status pejabat berhasil diaktifkan.');

        $this->assertDatabaseHas('tbmaster_pejabat', [
            'id_pejabat' => $nonaktif->id_pejabat,
            'status_aktif' => true,
        ]);
        $this->assertDatabaseHas('tbmaster_pejabat', [
            'id_pejabat' => $aktif->id_pejabat,
            'status_aktif' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('settings.pejabat-penandatangan.toggle-status', $nonaktif))
            ->assertRedirect(route('settings.pejabat-penandatangan'))
            ->assertSessionHas('success', 'Status pejabat berhasil dinonaktifkan.');

        $this->assertDatabaseHas('tbmaster_pejabat', [
            'id_pejabat' => $nonaktif->id_pejabat,
            'status_aktif' => false,
        ]);
    }

    /**
     * Operator dan tamu tidak dapat memanggil endpoint status pejabat.
     */
    public function test_only_admin_can_toggle_pejabat_status(): void
    {
        $pejabat = Pejabat::factory()->aktif()->create();
        $operator = User::factory()->operator()->create();

        $this->post(route('settings.pejabat-penandatangan.toggle-status', $pejabat))
            ->assertRedirect(route('login'));
        $this->actingAs($operator)
            ->post(route('settings.pejabat-penandatangan.toggle-status', $pejabat))
            ->assertForbidden();

        $this->assertDatabaseHas('tbmaster_pejabat', [
            'id_pejabat' => $pejabat->id_pejabat,
            'status_aktif' => true,
        ]);
    }

    /**
     * Setiap toggle dicatat dengan status lama dan baru pada activity log.
     */
    public function test_toggle_writes_activity_log(): void
    {
        $admin = User::factory()->admin()->create();
        $pejabat = Pejabat::factory()->aktif()->create();

        $this->actingAs($admin)
            ->post(route('settings.pejabat-penandatangan.toggle-status', $pejabat));

        $this->assertDatabaseHas('tblog_activity_logs', [
            'user_id' => $admin->id_user,
            'module' => 'pejabat',
            'activity' => 'UPDATE',
            'record_id' => $pejabat->id_pejabat,
        ]);

        $log = ActivityLog::query()
            ->where('module', 'pejabat')
            ->where('record_id', $pejabat->id_pejabat)
            ->latest('id_activity_log')
            ->firstOrFail();

        $this->assertSame(['status_aktif' => true], $log->old_values);
        $this->assertSame(['status_aktif' => false], $log->new_values);
    }
}
