<?php

namespace App\Http\Controllers\Surat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Surat\BatalkanSuratRequest;
use App\Models\ActivityLog;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\Pejabat;
use App\Models\Surat;
use App\Models\SuratDetail;
use App\Models\Warga;
use App\Services\SuratDocumentService;
use App\Services\SuratNumberService;
use App\Services\SuratPdfService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use SweetAlert2\Laravel\Swal;

/**
 * Mengelola alur pembuatan surat, pembuatan PDF, dan pembatalan surat.
 * Notifikasi hasil redirect dikirim melalui SweetAlert agar tidak dirender
 * sebagai alert flash biasa di halaman tujuan.
 */
class SuratController extends Controller
{
    public function create()
    {
        $kategoriSurat = KategoriSurat::query()
            ->orderBy('nama_kategori')
            ->get();

        return view('pages.letter.create-letter-step-1-3', compact('kategoriSurat'));
    }

    public function jenisByKategori(KategoriSurat $kategoriSurat): JsonResponse
    {
        $jenisSurat = JenisSurat::query()
            ->where('kategori_surat_id', $kategoriSurat->id_kategori_surat)
            ->where('is_active', true)
            ->orderBy('nama_jenis')
            ->get([
                'id_jenis_surat',
                'nama_jenis',
                'deskripsi',
            ]);

        return response()->json([
            'data' => $jenisSurat,
        ]);
    }

    public function storeStepFour(Request $request)
    {
        $validated = $request->validate([
            'kategori_surat_id' => [
                'required',
                'integer',
                'exists:tbmaster_kategori_surat,id_kategori_surat',
            ],
            'jenis_surat_id' => [
                'required',
                'integer',
                'exists:tbmaster_jenis_surat,id_jenis_surat',
            ],
            'warga_id' => [
                'required',
                'integer',
                'exists:tbmaster_warga,id_warga',
            ],
        ]);

        $jenisSurat = JenisSurat::query()
            ->where('id_jenis_surat', $validated['jenis_surat_id'])
            ->where('kategori_surat_id', $validated['kategori_surat_id'])
            ->where('is_active', true)
            ->first();

        if (! $jenisSurat) {
            return back()->withErrors([
                'jenis_surat_id' => 'Jenis surat tidak sesuai dengan kategori yang dipilih.',
            ]);
        }

        $warga = Warga::query()
            ->where('id_warga', $validated['warga_id'])
            ->where('is_active', true)
            ->first();

        if (! $warga) {
            return back()->withErrors([
                'warga_id' => 'Data warga tidak aktif atau tidak ditemukan.',
            ]);
        }

        session([
            'draft_surat.step_four' => [
                'kategori_surat_id' => $validated['kategori_surat_id'],
                'jenis_surat_id' => $validated['jenis_surat_id'],
                'warga_id' => $validated['warga_id'],
            ],
        ]);

        return redirect()->route('create-letter-step-4');
    }

    public function showStepFour()
    {
        $draft = session('draft_surat.step_four');

        if (! $draft) {
            Swal::error([
                'title' => 'Silakan pilih kategori, jenis surat, dan warga terlebih dahulu.',
            ]);

            return redirect()
                ->route('create-letter-step-1-to-3');
        }

        $kategoriSurat = KategoriSurat::findOrFail($draft['kategori_surat_id']);
        $jenisSurat = JenisSurat::findOrFail($draft['jenis_surat_id']);
        $warga = Warga::query()
            ->where('is_active', true)
            ->findOrFail($draft['warga_id']);
        $pejabat = Pejabat::aktif()
            ->orderBy('nama_pejabat')
            ->get();

        return view('pages.letter.create-letter-step-4', compact(
            'kategoriSurat',
            'jenisSurat',
            'warga',
            'pejabat'
        ));
    }

    public function storeStepFive(Request $request)
    {
        $draft = session('draft_surat.step_four');

        if (! $draft) {
            Swal::error([
                'title' => 'Silakan pilih data surat terlebih dahulu.',
            ]);

            return redirect()
                ->route('create-letter-step-1-to-3');
        }

        $validated = $request->validate([
            'pejabat_id' => [
                'required',
                'integer',
                'exists:tbmaster_pejabat,id_pejabat',
            ],
            'tanggal_surat' => [
                'required',
                'date',
            ],
            'keperluan' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $pejabat = Pejabat::aktif()
            ->where('id_pejabat', $validated['pejabat_id'])
            ->first();

        if (! $pejabat) {
            return back()->withErrors([
                'pejabat_id' => 'Pejabat tidak aktif atau tidak ditemukan.',
            ])->withInput();
        }

        session([
            'draft_surat.step_four_details' => [
                'pejabat_id' => $pejabat->id_pejabat,
                'tanggal_surat' => $validated['tanggal_surat'],
                'keperluan' => $validated['keperluan'] ?? null,
            ],
        ]);

        return redirect()->route('create-letter-step-5');
    }

    public function showStepFive()
    {
        $draft = session('draft_surat.step_four');
        $details = session('draft_surat.step_four_details');

        if (! $draft || ! $details) {
            Swal::error([
                'title' => 'Silakan lengkapi data surat terlebih dahulu.',
            ]);

            return redirect()
                ->route('create-letter-step-4');
        }

        $kategoriSurat = KategoriSurat::findOrFail(
            $draft['kategori_surat_id']
        );

        $jenisSurat = JenisSurat::findOrFail(
            $draft['jenis_surat_id']
        );

        $warga = Warga::findOrFail(
            $draft['warga_id']
        );

        $pejabat = Pejabat::findOrFail(
            $details['pejabat_id']
        );

        return view('pages.letter.create-letter-step-5', compact(
            'draft',
            'details',
            'kategoriSurat',
            'jenisSurat',
            'warga',
            'pejabat'
        ));
    }

    public function store(
        Request $request,
        SuratNumberService $numberService,
        SuratDocumentService $documentService,
        SuratPdfService $pdfService
    ) {
        $draft = session('draft_surat.step_four');
        $details = session('draft_surat.step_four_details');

        if (! $draft || ! $details) {
            Swal::error([
                'title' => 'Silakan lengkapi data surat terlebih dahulu.',
            ]);

            return redirect()
                ->route('create-letter-step-1-to-3');
        }

        // Validasi ulang data dari session dan database.
        $kategori = KategoriSurat::query()
            ->find($draft['kategori_surat_id']);

        $jenisSurat = JenisSurat::query()
            ->where('id_jenis_surat', $draft['jenis_surat_id'])
            ->where('kategori_surat_id', $draft['kategori_surat_id'])
            ->where('is_active', true)
            ->first();

        $warga = Warga::query()
            ->where('id_warga', $draft['warga_id'])
            ->where('is_active', true)
            ->first();

        $pejabat = Pejabat::aktif()
            ->where('id_pejabat', $details['pejabat_id'])
            ->first();

        if (! $kategori || ! $jenisSurat || ! $warga || ! $pejabat) {
            Swal::error([
                'title' => 'Data kategori, jenis surat, warga, atau pejabat sudah tidak valid.',
            ]);

            return redirect()
                ->route('create-letter-step-1-to-3');
        }

        $tanggalSurat = Carbon::parse($details['tanggal_surat']);

        // Penomoran dan penyimpanan surat berada dalam satu transaksi.
        $surat = DB::transaction(function () use (
            $numberService,
            $draft,
            $details,
            $kategori,
            $tanggalSurat
        ) {
            $nomor = $numberService->next(
                (int) $kategori->id_kategori_surat,
                (int) $tanggalSurat->format('Y'),
                (int) $tanggalSurat->format('n')
            );

            $surat = Surat::create([
                'nomor_urut' => $nomor['nomor_urut'],
                'nomor_surat' => $nomor['nomor_surat'],
                'tahun_nomor' => $nomor['tahun_nomor'],
                'kategori_surat_id' => $draft['kategori_surat_id'],
                'jenis_surat_id' => $draft['jenis_surat_id'],
                'warga_id' => $draft['warga_id'],
                'user_id' => auth()->id(),
                'pejabat_id' => $details['pejabat_id'],
                'tanggal_surat' => $tanggalSurat->toDateString(),
                'keperluan' => $details['keperluan'] ?? null,
                'status' => 'draft',
            ]);

            SuratDetail::create([
                'surat_id' => $surat->id_surat,
                'field_data' => null,
            ]);
            ActivityLog::create([
                'user_id' => auth()->id(),
                'activity' => 'CREATE',
                'module' => 'surat',
                'description' => 'Membuat surat: '.$surat->nomor_surat,
                'record_id' => $surat->id_surat,
                'old_values' => null,
                'new_values' => [
                    'nomor_surat' => $surat->nomor_surat,
                    'tanggal_surat' => $surat->tanggal_surat,
                    'status' => $surat->status,
                ],
            ]);

            return $surat;
        });

        // Bersihkan draft setelah surat berhasil disimpan.
        session()->forget('draft_surat.step_four');
        session()->forget('draft_surat.step_four_details');

        $pdfLock = Cache::lock('surat-pdf-'.$surat->id_surat, 43200);

        if (! $pdfLock->get()) {
            Swal::warning([
                'title' => 'PDF surat ini sedang diproses. Silakan coba beberapa saat lagi.',
            ]);

            return redirect()
                ->route('surat.result', $surat->id_surat);
        }

        // Buat dokumen DOCX dan PDF setelah surat berhasil disimpan.
        $docxPath = null;
        $backupPath = null;
        $previousPdfMoved = false;
        $newPdfInstalled = false;
        $databaseUpdated = false;

        try {
            $docxPath = $documentService->generateDocx($surat);

            $relativePath = 'surat/hasil/surat_'.$surat->id_surat.'.pdf';
            $finalPath = storage_path('app/private/'.$relativePath);

            File::ensureDirectoryExists(dirname($finalPath));

            // Amankan PDF lama jika tersedia.
            if (File::exists($finalPath)) {
                $backupPath = $finalPath.'.backup-'.bin2hex(random_bytes(8));

                if (! File::move($finalPath, $backupPath)) {
                    throw new \RuntimeException('PDF lama gagal diamankan.');
                }

                $previousPdfMoved = true;
            }

            // Buat PDF baru.
            $hash = $pdfService->generateFinalPdf($docxPath, $finalPath);
            $newPdfInstalled = true;

            // Simpan metadata PDF dalam transaksi database.
            DB::transaction(function () use ($surat, $relativePath, $hash) {
                $suratTerkunci = Surat::query()
                    ->lockForUpdate()
                    ->findOrFail($surat->id_surat);

                if ($suratTerkunci->status === 'dibatalkan') {
                    throw new \RuntimeException(
                        'Surat sudah dibatalkan dan tidak dapat diperbarui PDF-nya.'
                    );
                }

                $suratTerkunci->forceFill([
                    'file_hasil' => $relativePath,
                    'file_hash' => $hash,
                    'generated_at' => now(),
                    'status' => 'selesai',
                ])->save();
            });

            $databaseUpdated = true;

            // Transaksi berhasil, bersihkan backup tanpa menggagalkan PDF baru.
            if ($backupPath && File::exists($backupPath)) {
                try {
                    if (! File::delete($backupPath)) {
                        report(new \RuntimeException(
                            'PDF backup gagal dihapus: '.$backupPath
                        ));
                    }
                } catch (\Throwable $cleanupException) {
                    report(new \RuntimeException(
                        'Terjadi exception saat menghapus PDF backup: '.$backupPath,
                        0,
                        $cleanupException
                    ));
                }
            }

            Swal::success([
                'title' => 'Surat berhasil disimpan dan PDF berhasil dibuat.',
            ]);

            return redirect()->route('surat.result', $surat->id_surat);

        } catch (\Throwable $exception) {
            report($exception);

            // Buang PDF baru jika sudah terpasang.
            if (! $databaseUpdated) {
                if ($newPdfInstalled && File::exists($finalPath)) {
                    try {
                        if (! File::delete($finalPath)) {
                            report(new \RuntimeException(
                                'PDF baru gagal dihapus saat proses rollback: '.$finalPath
                            ));
                        }
                    } catch (\Throwable $deleteException) {
                        report(new \RuntimeException(
                            'Terjadi exception saat menghapus PDF baru: '.$finalPath,
                            0,
                            $deleteException
                        ));
                    }
                }

                if ($previousPdfMoved && $backupPath && File::exists($backupPath)) {
                    try {
                        if (! File::move($backupPath, $finalPath)) {
                            report(new \RuntimeException(
                                'PDF lama gagal dipulihkan dari backup: '.$backupPath
                            ));
                        }
                    } catch (\Throwable $restoreException) {
                        report(new \RuntimeException(
                            'Terjadi exception saat memulihkan PDF lama dari backup: '.$backupPath,
                            0,
                            $restoreException
                        ));
                    }
                }
            }

            Swal::warning([
                'title' => 'Surat berhasil disimpan, tetapi PDF gagal dibuat. Silakan coba kembali.',
            ]);

            return redirect()->route('surat.result', $surat->id_surat);

        } finally {
            try {
                if ($docxPath && File::exists($docxPath)) {
                    File::delete($docxPath);
                }
            } finally {
                $pdfLock->release();
            }
        }
    }

    public function showResult($id)
    {
        $surat = Surat::query()
            ->with([
                'kategoriSurat',
                'jenisSurat',
                'warga',
                'pejabat',
            ])
            ->findOrFail($id);

        // Operator hanya boleh melihat surat yang dibuat sendiri.
        if (
            auth()->user()->role !== 'admin' &&
            (int) $surat->user_id !== (int) auth()->id()
        ) {
            abort(403, 'Anda tidak memiliki akses untuk melihat surat ini.');
        }

        return view('pages.letter.letter-result', compact('surat'));
    }

    public function generateDocument(
        $id,
        SuratDocumentService $documentService,
        SuratPdfService $pdfService
    ) {
        $surat = Surat::query()
            ->with([
                'kategoriSurat',
                'jenisSurat',
                'warga',
                'pejabat',
            ])
            ->findOrFail($id);

        // Operator hanya boleh membuat ulang PDF surat miliknya sendiri.
        if (
            auth()->user()->role !== 'admin' &&
            (int) $surat->user_id !== (int) auth()->id()
        ) {
            abort(403, 'Anda tidak memiliki akses ke surat ini.');
        }

        if ($surat->status === 'dibatalkan') {
            Swal::error([
                'title' => 'Surat yang sudah dibatalkan tidak dapat dibuatkan PDF ulang.',
            ]);

            return redirect()
                ->route('surat.result', $surat->id_surat);
        }

        $pdfLock = Cache::lock('surat-pdf-'.$surat->id_surat, 43200);

        if (! $pdfLock->get()) {
            Swal::warning([
                'title' => 'PDF surat ini sedang diproses. Silakan coba beberapa saat lagi.',
            ]);

            return redirect()
                ->route('surat.result', $surat->id_surat);
        }

        $docxPath = null;
        $backupPath = null;
        $previousPdfMoved = false;
        $newPdfInstalled = false;
        $databaseUpdated = false;

        try {
            $docxPath = $documentService->generateDocx($surat);

            $relativePath = 'surat/hasil/surat_'.$surat->id_surat.'.pdf';
            $finalPath = storage_path('app/private/'.$relativePath);

            File::ensureDirectoryExists(dirname($finalPath));

            // Amankan PDF lama jika tersedia.
            if (File::exists($finalPath)) {
                $backupPath = $finalPath.'.backup-'.bin2hex(random_bytes(8));

                if (! File::move($finalPath, $backupPath)) {
                    throw new \RuntimeException('PDF lama gagal diamankan.');
                }

                $previousPdfMoved = true;
            }

            // Buat PDF baru.
            $hash = $pdfService->generateFinalPdf($docxPath, $finalPath);
            $newPdfInstalled = true;

            // Simpan metadata PDF dalam transaksi database.
            DB::transaction(function () use ($surat, $relativePath, $hash) {
                $suratTerkunci = Surat::query()
                    ->lockForUpdate()
                    ->findOrFail($surat->id_surat);

                if ($suratTerkunci->status === 'dibatalkan') {
                    throw new \RuntimeException(
                        'Surat sudah dibatalkan dan tidak dapat diperbarui PDF-nya.'
                    );
                }

                $suratTerkunci->forceFill([
                    'file_hasil' => $relativePath,
                    'file_hash' => $hash,
                    'generated_at' => now(),
                    'status' => 'selesai',
                ])->save();
            });

            $databaseUpdated = true;

            // Transaksi berhasil, bersihkan backup tanpa menggagalkan PDF baru.
            if ($backupPath && File::exists($backupPath)) {
                try {
                    if (! File::delete($backupPath)) {
                        report(new \RuntimeException(
                            'PDF backup gagal dihapus: '.$backupPath
                        ));
                    }
                } catch (\Throwable $cleanupException) {
                    report(new \RuntimeException(
                        'Terjadi exception saat menghapus PDF backup: '.$backupPath,
                        0,
                        $cleanupException
                    ));
                }
            }

            Swal::success([
                'title' => 'PDF surat berhasil dibuat ulang.',
            ]);

            return redirect()->route('surat.result', $surat->id_surat);

        } catch (\Throwable $exception) {
            report($exception);

            if (! $databaseUpdated) {
                if ($newPdfInstalled && File::exists($finalPath)) {
                    try {
                        if (! File::delete($finalPath)) {
                            report(new \RuntimeException(
                                'PDF baru gagal dihapus saat proses rollback: '.$finalPath
                            ));
                        }
                    } catch (\Throwable $deleteException) {
                        report(new \RuntimeException(
                            'Terjadi exception saat menghapus PDF baru: '.$finalPath,
                            0,
                            $deleteException
                        ));
                    }
                }

                if ($previousPdfMoved && $backupPath && File::exists($backupPath)) {
                    try {
                        if (! File::move($backupPath, $finalPath)) {
                            report(new \RuntimeException(
                                'PDF lama gagal dipulihkan dari backup: '.$backupPath
                            ));
                        }
                    } catch (\Throwable $restoreException) {
                        report(new \RuntimeException(
                            'Terjadi exception saat memulihkan PDF lama dari backup: '.$backupPath,
                            0,
                            $restoreException
                        ));
                    }
                }
            }

            Swal::error([
                'title' => 'PDF gagal dibuat. Silakan periksa konfigurasi atau coba kembali.',
            ]);

            return redirect()->route('surat.result', $surat->id_surat);

        } finally {
            try {
                if ($docxPath && File::exists($docxPath)) {
                    File::delete($docxPath);
                }
            } finally {
                $pdfLock->release();
            }
        }
    }

    public function showPdf($id)
    {
        $surat = Surat::query()->findOrFail($id);
        if ($surat->status === 'dibatalkan') {
            abort(403, 'Surat yang sudah dibatalkan tidak dapat dilihat.');
        }

        if (empty($surat->file_hasil) || empty($surat->file_hash)) {
            abort(404, 'File PDF surat belum tersedia.');
        }

        $filePath = Storage::disk('local')->path($surat->file_hasil);

        if (! is_file($filePath)) {
            abort(404, 'File PDF tidak ditemukan.');
        }

        // Periksa integritas file menggunakan SHA-256.
        $currentHash = hash_file('sha256', $filePath);

        if (
            $currentHash === false ||
            ! hash_equals($surat->file_hash, $currentHash)
        ) {
            abort(409, 'Integritas file PDF tidak valid. Silakan buat ulang PDF.');
        }

        return response()->file($filePath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="surat_'.$surat->id_surat.'.pdf"',
        ]);
    }

    public function downloadPdf($id)
    {
        $surat = Surat::query()->findOrFail($id);
        if ($surat->status === 'dibatalkan') {
            abort(403, 'Surat yang sudah dibatalkan tidak dapat diunduh.');
        }

        if (empty($surat->file_hasil) || empty($surat->file_hash)) {
            abort(404, 'File PDF surat belum tersedia.');
        }

        $filePath = Storage::disk('local')->path($surat->file_hasil);

        if (! is_file($filePath)) {
            abort(404, 'File PDF tidak ditemukan.');
        }

        // Periksa integritas file menggunakan SHA-256.
        $currentHash = hash_file('sha256', $filePath);

        if (
            $currentHash === false ||
            ! hash_equals($surat->file_hash, $currentHash)
        ) {
            abort(409, 'Integritas file PDF tidak valid. Silakan buat ulang PDF.');
        }

        return response()->download(
            $filePath,
            'surat_'.$surat->id_surat.'.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    /**
     * Membatalkan surat dan menyimpan alasan sebagai audit append-only.
     *
     * Status dikunci di dalam transaksi agar dua request bersamaan tidak dapat
     * membatalkan surat atau membuat catatan pembatalan ganda. Hak akses tetap
     * ditentukan server-side: Admin atau pembuat surat yang dapat melanjutkan.
     *
     * @param  BatalkanSuratRequest  $request  Alasan yang sudah tervalidasi.
     * @param  int|string  $id  ID surat yang akan dibatalkan.
     * @return RedirectResponse Redirect ke halaman asal aksi.
     */
    public function cancel(BatalkanSuratRequest $request, $id)
    {
        $validated = $request->validated();

        $berhasil = DB::transaction(function () use ($id, $validated) {
            $surat = Surat::query()
                ->lockForUpdate()
                ->findOrFail($id);

            // Admin boleh membatalkan semua surat.
            // Operator hanya boleh membatalkan surat miliknya.
            if (
                auth()->user()->role !== 'admin' &&
                (int) $surat->user_id !== (int) auth()->id()
            ) {
                abort(403, 'Anda tidak memiliki akses untuk membatalkan surat ini.');
            }

            // Surat yang sudah dibatalkan tidak boleh dibatalkan ulang.
            if ($surat->status === 'dibatalkan') {
                return false;
            }

            $statusSebelum = $surat->status;

            $surat->forceFill([
                'status' => 'dibatalkan',
            ])->save();

            ActivityLog::create([
                'user_id' => auth()->id(),
                'activity' => 'CANCEL',
                'module' => 'surat',
                'description' => 'Surat nomor '.$surat->nomor_surat
                    .' dibatalkan. Alasan: '.$validated['alasan'],
                'record_id' => $surat->id_surat,
                'old_values' => [
                    'status' => $statusSebelum,
                ],
                'new_values' => [
                    'status' => 'dibatalkan',
                    'alasan' => $validated['alasan'],
                ],
            ]);

            return true;
        });

        if (! $berhasil) {
            Swal::error([
                'title' => 'Surat sudah berstatus dibatalkan.',
            ]);

            return $this->redirectAfterCancel($request, $id);
        }

        Swal::success([
            'title' => 'Surat berhasil dibatalkan.',
        ]);

        return $this->redirectAfterCancel($request, $id);
    }

    /**
     * Mengembalikan ringkasan audit pembatalan untuk modal Arsip Surat.
     *
     * Hanya data presentasi yang disetujui yang dikirim agar endpoint tidak
     * membocorkan kolom sensitif dari surat, warga, atau pengguna.
     *
     * @param  Surat  $surat  Surat yang diambil melalui binding id_surat.
     * @return JsonResponse Ringkasan pembatalan atau error berbahasa Indonesia.
     */
    public function cancellationDetails(Surat $surat): JsonResponse
    {
        $surat->loadMissing('warga');

        // Query eksplisit dipakai agar filter audit diterapkan sebelum mengambil
        // log terbaru; ini menghindari relasi agregat yang dapat mengabaikan
        // filter CANCEL pada beberapa versi driver database.
        $pembatalan = ActivityLog::query()
            ->with('user')
            ->where('record_id', $surat->id_surat)
            ->where('module', 'surat')
            ->where('activity', 'CANCEL')
            ->latest('created_at')
            ->latest('id_activity_log')
            ->first();

        if ($surat->status !== 'dibatalkan' || ! $pembatalan) {
            return response()->json([
                'success' => false,
                'message' => 'Data pembatalan surat belum tersedia.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id_surat' => $surat->id_surat,
                'nomor_surat' => $surat->nomor_surat,
                'nama_warga' => $surat->warga?->nama_lengkap ?? '-',
                'alasan' => data_get($pembatalan->new_values, 'alasan')
                    ?? 'Alasan pembatalan tidak tercatat.',
                'dibatalkan_oleh' => $pembatalan->user?->name ?? 'Tidak diketahui',
                'waktu_pembatalan' => $pembatalan->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? 'Tidak diketahui',
            ],
        ]);
    }

    /**
     * Menentukan halaman kembali setelah pembatalan tanpa mempercayai URL
     * redirect dari klien; parameter filter hanya diteruskan dari query Arsip.
     *
     * @param  BatalkanSuratRequest  $request  Request pembatalan.
     * @param  int|string  $id  ID surat yang diproses.
     * @return RedirectResponse Redirect terkontrol.
     */
    private function redirectAfterCancel(BatalkanSuratRequest $request, int|string $id)
    {
        if ($request->input('source') !== 'arsip') {
            return redirect()->route('surat.result', $id);
        }

        $allowedFilters = $request->only([
            'q',
            'tanggal_mulai',
            'tanggal_selesai',
            'status',
            'page',
        ]);

        return redirect()->route('arsip.index', array_filter($allowedFilters, static fn ($value) => $value !== null && $value !== ''));
    }
}
