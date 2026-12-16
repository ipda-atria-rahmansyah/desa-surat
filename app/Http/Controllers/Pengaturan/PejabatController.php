<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengaturan\StorePejabatRequest;
use App\Http\Requests\Pengaturan\TogglePejabatStatusRequest;
use App\Http\Requests\Pengaturan\UpdatePejabatRequest;
use App\Models\ActivityLog;
use App\Models\Pejabat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use SweetAlert2\Laravel\Swal;

/**
 * Menangani form tambah pejabat penandatangan pada area Pengaturan Admin.
 *
 * Controller ini sengaja hanya memproses tambah sesuai scope M18; edit, hapus,
 * dan perubahan status tetap menjadi pekerjaan terpisah.
 */
class PejabatController extends Controller
{
    /**
     * Menampilkan form pejabat baru dengan status aktif sebagai nilai awal.
     *
     * @return View Halaman form tambah pejabat.
     */
    public function create(): View
    {
        return view('pages.pengaturan.pejabat-penandatangan.create', [
            'statusAktifDefault' => true,
        ]);
    }

    /**
     * Menampilkan form edit data pejabat penandatangan.
     */
    public function edit(Pejabat $pejabat): View
    {
        return view('pages.pengaturan.pejabat-penandatangan.edit', [
            'pejabat' => $pejabat,
            'statusAktifDefault' => $pejabat->status_aktif,
        ]);
    }

    /**
     * Menyimpan pejabat baru memakai hanya atribut yang lolos validasi.
     *
     * @param  StorePejabatRequest  $request  Request Admin yang tervalidasi.
     * @return RedirectResponse Kembali ke daftar dengan pesan sukses.
     */
    public function store(StorePejabatRequest $request): RedirectResponse
    {
        $pejabat = DB::transaction(function () use ($request) {
            $pejabat = Pejabat::create($request->validated());

            ActivityLog::create([
                'user_id' => $request->user()->getAuthIdentifier(),
                'activity' => 'CREATE',
                'module' => 'pejabat',
                'description' => 'Menambahkan pejabat penandatangan: '.$pejabat->nama_pejabat,
                'record_id' => $pejabat->getKey(),
                'old_values' => null,
                'new_values' => $pejabat->only([
                    'nama_pejabat',
                    'jabatan',
                    'nip',
                    'status_aktif',
                ]),
            ]);

            return $pejabat;
        });

        Swal::success([
            'title' => 'Data pejabat berhasil disimpan.',
        ]);

        return to_route('settings.pejabat-penandatangan');
    }

    /**
     * Memperbarui data pejabat dan mencatat riwayat perubahan.
     */
    public function update(
        UpdatePejabatRequest $request,
        Pejabat $pejabat
    ): RedirectResponse {
        DB::transaction(function () use ($request, $pejabat) {
            $oldValues = $pejabat->only([
                'nama_pejabat',
                'jabatan',
                'nip',
                'pangkat',
                'status_aktif',
            ]);

            $pejabat->update($request->validated());

            ActivityLog::create([
                'user_id' => $request->user()->getAuthIdentifier(),
                'activity' => 'UPDATE',
                'module' => 'pejabat',
                'description' => 'Memperbarui data pejabat penandatangan: '.$pejabat->nama_pejabat,
                'record_id' => $pejabat->getKey(),
                'old_values' => $oldValues,
                'new_values' => $pejabat->only([
                    'nama_pejabat',
                    'jabatan',
                    'nip',
                    'pangkat',
                    'status_aktif',
                ]),
            ]);
        });

        Swal::success([
            'title' => 'Data pejabat berhasil diperbarui.',
        ]);

        return to_route('settings.pejabat-penandatangan');
    }

    /**
     * Membalik status aktif pejabat penandatangan secara aman.
     *
     * Banyak pejabat aktif diperbolehkan sesuai keputusan bisnis. Lock baris
     * target mencegah dua request bersamaan membaca status lama yang sama.
     *
     * @param  TogglePejabatStatusRequest  $request  Request Admin tervalidasi.
     * @param  Pejabat  $pejabat  Pejabat yang statusnya akan dibalik.
     * @return RedirectResponse Kembali ke daftar pejabat dengan pesan hasil aksi.
     */
    public function toggleStatus(
        TogglePejabatStatusRequest $request,
        Pejabat $pejabat
    ): RedirectResponse {
        $newStatus = DB::transaction(function () use ($pejabat, $request): bool {
            $target = Pejabat::query()
                ->whereKey($pejabat->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $oldStatus = $target->status_aktif;
            $newStatus = ! $oldStatus;

            $target->update([
                'status_aktif' => $newStatus,
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->getAuthIdentifier(),
                'activity' => 'UPDATE',
                'module' => 'pejabat',
                'description' => ($newStatus ? 'Mengaktifkan' : 'Menonaktifkan')
                    .' pejabat penandatangan: '.$target->nama_pejabat,
                'record_id' => $target->getKey(),
                'old_values' => [
                    'status_aktif' => $oldStatus,
                ],
                'new_values' => [
                    'status_aktif' => $newStatus,
                ],
            ]);

            return $newStatus;
        });

        $message = 'Status pejabat berhasil '.($newStatus ? 'diaktifkan.' : 'dinonaktifkan.');

        Swal::success(['title' => $message]);

        return to_route('settings.pejabat-penandatangan');
    }

    /**
     * Menghapus pejabat yang belum pernah digunakan dalam surat.
     */
    public function destroy(Pejabat $pejabat): RedirectResponse
    {
        if ($pejabat->surat()->exists()) {
            Swal::error([
                'title' => 'Pejabat tidak dapat dihapus karena sudah digunakan dalam surat. Silakan nonaktifkan pejabat tersebut.',
            ]);

            return to_route('settings.pejabat-penandatangan');
        }

        DB::transaction(function () use ($pejabat) {
            $oldValues = $pejabat->only([
                'nama_pejabat',
                'jabatan',
                'nip',
                'pangkat',
                'status_aktif',
            ]);

            $namaPejabat = $pejabat->nama_pejabat;

            $pejabat->delete();

            ActivityLog::create([
                'user_id' => auth()->id(),
                'activity' => 'DELETE',
                'module' => 'pejabat',
                'description' => 'Menghapus pejabat penandatangan: '.$namaPejabat,
                'record_id' => $pejabat->getKey(),
                'old_values' => $oldValues,
                'new_values' => null,
            ]);
        });

        Swal::success(['title' => 'Data pejabat berhasil dihapus']);

        return to_route('settings.pejabat-penandatangan');
    }
}
