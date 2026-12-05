<?php

namespace App\Http\Controllers\Warga;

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
        $desa = Desa::query()->orderBy('id_desa')->firstOrFail();

        $warga = Warga::create([
            ...$request->validated(),
            'desa_id' => $desa->getKey(),
            'create_by' => $request->user()->getAuthIdentifier(),
        ]);
        $activityRecorder->record('CREATE', 'Warga', 'Data warga baru berhasil disimpan.', $warga);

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
        $warga->update([
            ...$request->validated(),
            'modify_by' => $request->user()->getAuthIdentifier(),
        ]);

        return to_route('warga.index')
            ->with('success', 'Data warga berhasil diperbarui.');
    }

    public function toggleStatus(Warga $warga): RedirectResponse
    {
        $newStatus = !$warga->is_active;

        $warga->update([
            'is_active' => $newStatus,
            'modify_by' => request()->user()->getAuthIdentifier(),
        ]);

        return to_route('warga.index')
            ->with(
                'success',
                $newStatus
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
