<?php

namespace App\Http\Controllers\Warga;

use App\Exports\WargaExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Warga\ExportWargaRequest;
use App\Http\Requests\Warga\StoreWargaRequest;
use App\Http\Requests\Warga\UpdateWargaRequest;
use App\Models\ActivityLog;
use App\Models\Desa;
use App\Models\Warga;
use App\Support\Activity\ActivityRecorder;
use App\Support\Warga\WargaFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WargaController extends Controller
{
    public function create(): View
    {
        return view('warga.create');
    }

    public function store(StoreWargaRequest $request, ActivityRecorder $activityRecorder): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $desa = Desa::query()->orderBy('id_desa')->firstOrFail();

            $warga = Warga::create([
                ...$request->validated(),
                'desa_id' => $desa->getKey(),
                'create_by' => $request->user()->getAuthIdentifier(),
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->getAuthIdentifier(),
                'activity' => 'CREATE',
                'module' => 'warga',
                'description' => 'Menambahkan data warga: '.$warga->nama_lengkap,
                'record_id' => $warga->getKey(),
                'old_values' => null,
                'new_values' => $warga->only([
                    'nama_lengkap',
                    'kedusunan',
                ]),
            ]);
        });

        return to_route('warga.index')
            ->with('success', 'Data warga berhasil disimpan.');
    }

    public function show(Warga $warga): View
    {
        $warga->load(['desa', 'pembuat', 'pengubah']);

        return view('pages.warga.show', compact('warga'));
    }

    public function edit(Warga $warga): View
    {
        return view('pages.warga.edit', compact('warga'));
    }

    public function update(
        UpdateWargaRequest $request,
        Warga $warga
    ): RedirectResponse {
        DB::transaction(function () use ($request, $warga) {
            $oldValues = $warga->only([
                'nama_lengkap',
                'kedusunan',
            ]);

            $warga->update([
                ...$request->validated(),
                'modify_by' => $request->user()->getAuthIdentifier(),
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->getAuthIdentifier(),
                'activity' => 'UPDATE',
                'module' => 'warga',
                'description' => 'Memperbarui data warga: '.$warga->nama_lengkap,
                'record_id' => $warga->getKey(),
                'old_values' => $oldValues,
                'new_values' => $warga->only([
                    'nama_lengkap',
                    'kedusunan',
                ]),
            ]);
        });

        return to_route('warga.index')
            ->with('success', 'Data warga berhasil diperbarui.');
    }

    public function toggleStatus(Warga $warga): RedirectResponse
    {
        DB::transaction(function () use ($warga) {
            $oldStatus = $warga->is_active;
            $newStatus = ! $oldStatus;

            $warga->update([
                'is_active' => $newStatus,
                'modify_by' => request()->user()->getAuthIdentifier(),
            ]);

            ActivityLog::create([
                'user_id' => request()->user()->getAuthIdentifier(),
                'activity' => 'UPDATE',
                'module' => 'warga',
                'description' => $newStatus
                    ? 'Mengaktifkan data warga: '.$warga->nama_lengkap
                    : 'Menonaktifkan data warga: '.$warga->nama_lengkap,
                'record_id' => $warga->getKey(),
                'old_values' => [
                    'is_active' => $oldStatus,
                ],
                'new_values' => [
                    'is_active' => $newStatus,
                ],
            ]);
        });

        return to_route('warga.index')
            ->with(
                'success',
                $warga->is_active
                    ? 'Data warga berhasil diaktifkan.'
                    : 'Data warga berhasil dinonaktifkan.'
            );
    }

    /**
     * Mengunduh semua kolom data warga sesuai filter modal dan mencatat export.
     *
     * @param  ExportWargaRequest  $request  Filter periode/status tervalidasi.
     * @param  ActivityRecorder  $activityRecorder  Pencatat audit aktivitas.
     * @return BinaryFileResponse File XLSX hasil export.
     */
    public function export(ExportWargaRequest $request, ActivityRecorder $activityRecorder): BinaryFileResponse
    {
        $filters = $request->validated();
        $count = WargaFilter::applyExport(Warga::query(), $filters)->count();
        $activityRecorder->record(
            'EXPORT',
            'warga',
            'Mengekspor data warga ('.$count.' data; filter periode dan status diterapkan).',
        );

        return Excel::download(
            new WargaExport($filters),
            'Data_Warga_'.now()->format('Ymd_His').'.xlsx'
        );
    }

    /**
     * Mengembalikan jumlah warga sesuai filter modal tanpa membuka data warga.
     *
     * @param  ExportWargaRequest  $request  Filter periode dan status tervalidasi.
     */
    public function exportCount(ExportWargaRequest $request): JsonResponse
    {
        return response()->json([
            'count' => WargaFilter::applyExport(Warga::query(), $request->validated())->count(),
        ]);
    }
}
