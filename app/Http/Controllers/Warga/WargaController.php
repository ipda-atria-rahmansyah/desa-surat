<?php

namespace App\Http\Controllers\Warga;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;
use App\Exports\WargaExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Warga\StoreWargaRequest;
use App\Http\Requests\Warga\UpdateWargaRequest;
use App\Models\Desa;
use App\Models\Warga;
use App\Support\Activity\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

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
                'description' => 'Menambahkan data warga: ' . $warga->nama_lengkap,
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
                'description' => 'Memperbarui data warga: ' . $warga->nama_lengkap,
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
            $newStatus = !$oldStatus;

            $warga->update([
                'is_active' => $newStatus,
                'modify_by' => request()->user()->getAuthIdentifier(),
            ]);

            ActivityLog::create([
                'user_id' => request()->user()->getAuthIdentifier(),
                'activity' => 'UPDATE',
                'module' => 'warga',
                'description' => $newStatus
                    ? 'Mengaktifkan data warga: ' . $warga->nama_lengkap
                    : 'Menonaktifkan data warga: ' . $warga->nama_lengkap,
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

    public function export(): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $term = trim((string) request('q', ''));
        $status = request('status');

        if (!in_array($status, ['', 'aktif', 'nonaktif'], true)) {
            $status = '';
        }

        return Excel::download(
            new WargaExport($term, $status),
            'Data_Warga_' . now()->format('Ymd_His') . '.xlsx'
        );
    }
}
