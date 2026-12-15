<?php

namespace App\Http\Controllers\Surat;

use App\Http\Controllers\Controller;
use App\Models\Warga;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WargaLookupController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit.',
        ]);

        $warga = Warga::query()
            ->where('nik', $validated['nik'])
            ->where('is_active', true)
            ->first();

        if (! $warga) {
            return response()->json([
                'message' => 'Data warga aktif tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'data' => [
                'id_warga' => $warga->id_warga,
                'nik' => $warga->nik,
                'nama_lengkap' => $warga->nama_lengkap,
                'tempat_lahir' => $warga->tempat_lahir,
                'tanggal_lahir' => $warga->tanggal_lahir?->format('d-m-Y'),
                'jenis_kelamin' => $warga->jenis_kelamin,
                'alamat' => $warga->alamat,
                'rt' => $warga->rt,
                'rw' => $warga->rw,
                'kedusunan' => $warga->kedusunan,
                'agama' => $warga->agama,
                'status_perkawinan' => $warga->status_perkawinan,
                'pekerjaan' => $warga->pekerjaan,
            ],
        ]);
    }
}
