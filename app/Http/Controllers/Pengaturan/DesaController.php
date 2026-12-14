<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengaturan\UpdateDesaRequest;
use App\Models\ActivityLog;
use App\Models\Desa;
use App\Support\Activity\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

/**
 * Menangani tampilan dan perubahan informasi desa pada modul Pengaturan Admin.
 *
 * Record desa dipilih secara deterministik berdasarkan ID terkecil sesuai
 * keputusan M16 dan M19, sehingga frontend tidak perlu mengirim id_desa.
 */
class DesaController extends Controller
{
    /**
     * Menampilkan desa pertama secara deterministik untuk halaman informasi.
     *
     * Sistem dirancang memakai satu desa, tetapi schema masih memungkinkan
     * beberapa record. Pengurutan ID menjaga hasil tetap konsisten tanpa
     * mengubah schema atau menghapus data lain.
     *
     * @return View Halaman informasi desa beserta data desa atau null.
     */
    public function show(): View
    {
        $desa = Desa::query()
            ->select([
                'id_desa',
                'nama_desa',
                'kecamatan',
                'kabupaten',
                'provinsi',
                'alamat_kantor',
                'kode_pos',
                'logo',
                'updated_at',
            ])
            ->orderBy('id_desa')
            ->first();

        return view('pages.pengaturan.data-desa', compact('desa'));
    }

    /**
     * Menyimpan perubahan data desa dari modal Admin.
     *
     * File baru disimpan terlebih dahulu pada disk public. Database diperbarui
     * dalam transaksi, kemudian logo lama yang berada di folder terkontrol
     * dihapus setelah transaksi berhasil. Jika database gagal, file baru
     * dibersihkan agar tidak meninggalkan file yatim.
     *
     * @param  UpdateDesaRequest  $request  Data desa yang sudah tervalidasi.
     * @return RedirectResponse Kembali ke halaman Data Desa dengan status operasi.
     */

    public function update(UpdateDesaRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $newLogoPath = null;
        $oldLogoPath = null;

        try {
            if ($request->hasFile('logo')) {
                $newLogoPath = $this->storeLogo($request);
                $validated['logo'] = $newLogoPath;
            }

            $result = DB::transaction(function () use (
                $validated,
                &$oldLogoPath
            ): array {
                $desa = Desa::query()
                    ->orderBy('id_desa')
                    ->lockForUpdate()
                    ->first();

                if (! $desa) {
                    throw new \RuntimeException(
                        'Data desa belum tersedia sehingga tidak dapat diperbarui.'
                    );
                }

                $fields = [
                    'nama_desa',
                    'kecamatan',
                    'kabupaten',
                    'provinsi',
                    'alamat_kantor',
                    'kode_pos',
                    'logo',
                ];

                $oldValues = $desa->only($fields);
                $oldLogoPath = $desa->logo;

                $desa->fill($validated);

                $changedFields = array_keys($desa->getDirty());
                $changedFields = array_values(array_intersect(
                    $changedFields,
                    $fields
                ));

                if (empty($changedFields)) {
                    return [
                        'updated' => false,
                        'id' => $desa->getKey(),
                    ];
                }

                $newValues = [];

                foreach ($changedFields as $field) {
                    $newValues[$field] = $desa->getAttribute($field);
                }

                $desa->save();

                $oldChangedValues = array_intersect_key(
                    $oldValues,
                    array_flip($changedFields)
                );

                ActivityLog::create([
                    'user_id' => auth()->id(),
                    'activity' => 'UPDATE',
                    'module' => 'desa',
                    'description' => 'Memperbarui data desa: ' . $desa->nama_desa,
                    'record_id' => $desa->getKey(),
                    'old_values' => $oldChangedValues,
                    'new_values' => $newValues,
                ]);

                return [
                    'updated' => true,
                    'id' => $desa->getKey(),
                ];
            });
            $activityRecorder->record('UPDATE', 'Pengaturan Desa', 'Data desa berhasil diperbarui.', $desa);

            if (
                $newLogoPath !== null
                && $oldLogoPath !== null
                && $this->isManagedLogoPath($oldLogoPath)
            ) {
                Storage::disk('public')->delete($oldLogoPath);
            }
        } catch (Throwable $exception) {
            if ($newLogoPath !== null) {
                Storage::disk('public')->delete($newLogoPath);
            }

            report($exception);

            return to_route('settings.data-desa')
                ->with('error', 'Data desa gagal diperbarui. Silakan coba lagi.');
        }

        return to_route('settings.data-desa')
            ->with(
                'success',
                $result['updated']
                    ? 'Data desa berhasil diperbarui.'
                    : 'Tidak ada perubahan data desa.'
            );
    }

    /**
     * Menyimpan logo baru pada folder public yang khusus untuk logo desa.
     *
     * @param  UpdateDesaRequest  $request  Request berisi UploadedFile tervalidasi.
     * @return string Path relatif logo pada disk public.
     */
    private function storeLogo(UpdateDesaRequest $request): string
    {
        return $request->file('logo')->store('desa/logo', 'public');
    }

    /**
     * Memastikan penghapusan hanya menyentuh path logo yang dibuat aplikasi.
     *
     * @param  string|null  $path  Path lama dari database.
     * @return bool True jika path berada di folder logo desa yang dikenal.
     */
    private function isManagedLogoPath(?string $path): bool
    {
        return is_string($path) && str_starts_with($path, 'desa/logo/');
    }
}
