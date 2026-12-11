<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use Illuminate\Support\Facades\Auth;

final class DashboardData
{
    public static function all(): array
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';

        /*
        |--------------------------------------------------------------------------
        | Statistik Umum Seluruh Desa
        |--------------------------------------------------------------------------
        */

        // Surat yang tidak dibatalkan.
        $activeLetters = Surat::where('status', '!=', 'dibatalkan');

        // Total warga aktif.
        $totalWargaAktif = Warga::where('is_active', true)->count();

        // Total surat seluruh desa.
        $totalSurat = (clone $activeLetters)->count();

        // Total surat selesai seluruh desa.
        $totalSuratSelesai = (clone $activeLetters)
            ->where('status', 'selesai')
            ->count();

        // Total pengguna aktif.
        $totalPenggunaAktif = User::where('is_active', true)->count();

        /*
        |--------------------------------------------------------------------------
        | Grafik Surat Berdasarkan Kategori
        |--------------------------------------------------------------------------
        */

        $categories = KategoriSurat::withCount([
            'surat' => function ($query) {
                $query->where('status', '!=', 'dibatalkan');
            },
        ])->get();

        $tones = ['people', 'business', 'welfare', 'other'];

        $categoryData = $categories->values()->map(
            function ($category, $index) use ($tones) {
                return [
                    'name' => $category->nama_kategori,
                    'value' => $category->surat_count,
                    'tone' => $tones[$index % count($tones)],
                ];
            }
        )->all();

        /*
        |--------------------------------------------------------------------------
        | Statistik Dashboard Berdasarkan Role
        |--------------------------------------------------------------------------
        */

        if ($isAdmin) {

            // Dashboard Admin: 6 kartu statistik.
            $statistics = [
                [
                    'label' => 'Total Warga Aktif',
                    'value' => number_format($totalWargaAktif, 0, ',', '.'),
                    'note' => 'Warga aktif terdaftar',
                    'icon' => 'bi-people-fill',
                    'tone' => 'blue',
                ],
                [
                    'label' => 'Total Surat',
                    'value' => number_format($totalSurat, 0, ',', '.'),
                    'note' => 'Seluruh surat desa',
                    'icon' => 'bi-file-earmark-text-fill',
                    'tone' => 'green',
                ],
                [
                    'label' => 'Surat Selesai',
                    'value' => number_format($totalSuratSelesai, 0, ',', '.'),
                    'note' => 'Surat berstatus selesai',
                    'icon' => 'bi-check-circle-fill',
                    'tone' => 'purple',
                ],
                [
                    'label' => 'Kategori Surat',
                    'value' => number_format(KategoriSurat::count(), 0, ',', '.'),
                    'note' => 'Kategori tersedia',
                    'icon' => 'bi-folder-fill',
                    'tone' => 'orange',
                ],
                [
                    'label' => 'Jenis Surat',
                    'value' => number_format(JenisSurat::count(), 0, ',', '.'),
                    'note' => 'Jenis surat terdaftar',
                    'icon' => 'bi-file-earmark-text-fill',
                    'tone' => 'purple',
                ],
                [
                    'label' => 'Pengguna Aktif',
                    'value' => number_format($totalPenggunaAktif, 0, ',', '.'),
                    'note' => 'Admin dan operator aktif',
                    'icon' => 'bi-person-check-fill',
                    'tone' => 'blue',
                ],
            ];

            // Admin melihat surat terbaru dari seluruh operator.
            $letterQuery = clone $activeLetters;

        } else {

            // Total surat yang dibuat operator yang sedang login.
            $totalSuratOperator = (clone $activeLetters)
                ->where('user_id', $user->id_user)
                ->count();

            // Dashboard Operator: 4 kartu statistik.
            $statistics = [
                [
                    'label' => 'Total Warga Aktif',
                    'value' => number_format($totalWargaAktif, 0, ',', '.'),
                    'note' => 'Warga aktif seluruh desa',
                    'icon' => 'bi-people-fill',
                    'tone' => 'blue',
                ],
                [
                    'label' => 'Surat Saya',
                    'value' => number_format($totalSuratOperator, 0, ',', '.'),
                    'note' => 'Surat yang Anda buat',
                    'icon' => 'bi-file-earmark-text-fill',
                    'tone' => 'green',
                ],
                [
                    'label' => 'Total Surat Desa',
                    'value' => number_format($totalSurat, 0, ',', '.'),
                    'note' => 'Seluruh surat desa',
                    'icon' => 'bi-files',
                    'tone' => 'orange',
                ],
                [
                    'label' => 'Surat Selesai',
                    'value' => number_format($totalSuratSelesai, 0, ',', '.'),
                    'note' => 'Surat selesai seluruh desa',
                    'icon' => 'bi-check-circle-fill',
                    'tone' => 'purple',
                ],
            ];

            // Operator hanya melihat surat yang dibuat sendiri.
            $letterQuery = (clone $activeLetters)
                ->where('user_id', $user->id_user);
        }

        /*
        |--------------------------------------------------------------------------
        | Surat Terbaru
        |--------------------------------------------------------------------------
        */

        $letters = $letterQuery
            ->with(['jenisSurat', 'warga'])
            ->latest('created_at')
            ->take(5)
            ->get()
            ->map(function ($letter) {
                return [
                    'number' => $letter->nomor_surat ?? '-',
                    'type' => $letter->jenisSurat?->nama_jenis ?? '-',
                    'resident' => $letter->warga?->nama_lengkap ?? '-',
                    'date' => $letter->created_at
                        ? $letter->created_at
                            ->locale('id')
                            ->translatedFormat('d M Y')
                        : '-',
                    'status' => match ($letter->status) {
                        'selesai' => 'Selesai',
                        'draft' => 'Draft',
                        'dibatalkan' => 'Dibatalkan',
                        default => $letter->status,
                    },
                ];
            })
            ->all();

        /*
        |--------------------------------------------------------------------------
        | Aktivitas Pengguna Terbaru (Admin)
        |--------------------------------------------------------------------------
        */

        $activities = $isAdmin
            ? ActivityLog::with('user')
                ->orderByDesc('created_at')
                ->orderByDesc('id_activity_log')
                ->take(5)
                ->get()
            : collect();

        /*
        |--------------------------------------------------------------------------
        | Data yang Dikirim ke Dashboard
        |--------------------------------------------------------------------------
        */

        return [
            'userName' => $user->name,
            'isAdmin' => $isAdmin,
            'today' => now()
                ->locale('id')
                ->translatedFormat('l, d F Y'),

            'statistics' => $statistics,
            'letters' => $letters,
            'categories' => $categoryData,

            'totalCategoryLetters' => array_sum(
                array_column($categoryData, 'value')
            ),

            'activities' => $activities,
        ];
    }
}
