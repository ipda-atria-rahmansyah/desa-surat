<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Pages\ModulePageController;
use App\Http\Controllers\Pengaturan\DesaController;
use App\Http\Controllers\Pengaturan\PejabatController;
use App\Http\Controllers\Rekap\RekapExportController;
use App\Http\Controllers\Surat\SuratController;
use App\Http\Controllers\Surat\WargaLookupController;
use App\Http\Controllers\Warga\WargaController;
use App\Http\Controllers\Warga\WargaImportController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    // Dashboard umum hanya dapat dibuka pengguna login; admin/operator dipilih server-side.
    Route::get('/', DashboardController::class)->name('dashboard');
    // Endpoint eksplisit admin memakai middleware role agar operator menerima 403.
    Route::get('/dashboard/admin', DashboardController::class)->middleware('role:admin')->name('dashboard.admin');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/buat-surat', [SuratController::class, 'create'])->name('create-letter-step-1-to-3');
    Route::get('/buat-surat/kategori/{kategoriSurat}/jenis', [SuratController::class, 'jenisByKategori'])
        ->whereNumber('kategoriSurat')
        ->name('surat.jenis-by-kategori');
    Route::get('/buat-surat/cari-warga', [WargaLookupController::class, 'show'])
        ->name('surat.warga.lookup');
    Route::post('/buat-surat/langkah-4', [SuratController::class, 'storeStepFour'])
        ->name('create-letter-step-4.store');
    Route::get('/buat-surat/langkah-4', [SuratController::class, 'showStepFour'])
        ->name('create-letter-step-4');
    Route::post('/buat-surat/langkah-5', [SuratController::class, 'storeStepFive'])
        ->name('create-letter-step-5.store');
    Route::get('/buat-surat/langkah-5', [SuratController::class, 'showStepFive'])
        ->name('create-letter-step-5');
    Route::post('/buat-surat/simpan', [SuratController::class, 'store'])
        ->name('surat.store');
    Route::get('/buat-surat/hasil/{id}', [SuratController::class, 'showResult'])
        ->whereNumber('id')
        ->name('surat.result');
    Route::post('/buat-surat/hasil/{id}/generate', [SuratController::class, 'generateDocument'])
        ->whereNumber('id')
        ->name('surat.generate');
    Route::get('/buat-surat/hasil/{id}/pdf', [SuratController::class, 'showPdf'])
        ->whereNumber('id')
        ->name('surat.pdf');
    Route::get('/buat-surat/hasil/{id}/download', [SuratController::class, 'downloadPdf'])
        ->whereNumber('id')
        ->name('surat.download');
    Route::post('/buat-surat/hasil/{id}/batal', [SuratController::class, 'cancel'])
        ->whereNumber('id')
        ->name('surat.cancel');
    Route::get('/arsip/{surat}/pembatalan', [SuratController::class, 'cancellationDetails'])
        ->whereNumber('surat')
        ->name('arsip.pembatalan');
    Route::get('/data-warga', [ModulePageController::class, 'warga'])->name('warga.index');
    Route::get('/data-warga/tambah', [WargaController::class, 'create'])->name('warga.create');
    Route::post('/data-warga', [WargaController::class, 'store'])->name('warga.store');
    Route::get('/data-warga/template-excel', [WargaImportController::class, 'downloadTemplate'])
        ->name('warga.template');
    Route::get('/data-warga/import', [WargaImportController::class, 'create'])
        ->name('warga.import');
    Route::post('/data-warga/import/preview', [WargaImportController::class, 'preview'])
        ->name('warga.import.preview');
    Route::post('/data-warga/import/simpan', [WargaImportController::class, 'store'])
        ->name('warga.import.store');

    Route::get('/data-warga/{warga}', [WargaController::class, 'show'])
        ->whereNumber('warga')
        ->name('warga.show');

    Route::get('/data-warga/{warga}/edit', [WargaController::class, 'edit'])
        ->whereNumber('warga')
        ->name('warga.edit');

    Route::put('/data-warga/{warga}', [WargaController::class, 'update'])
        ->whereNumber('warga')
        ->name('warga.update');

    Route::patch('/data-warga/{warga}/toggle-status', [WargaController::class, 'toggleStatus'])
        ->whereNumber('warga')
        ->name('warga.toggle-status');
    Route::get('/data-warga/export/count', [WargaController::class, 'exportCount'])
        ->name('warga.export.count');
    Route::get('/data-warga/export', [WargaController::class, 'export'])
        ->name('warga.export');
    Route::get('/arsip-surat', [ModulePageController::class, 'arsip'])->name('arsip.index');
    Route::get('/rekapitulasi-surat', [ModulePageController::class, 'rekap'])->name('rekap.index');
    Route::get('/rekapitulasi-surat/export', RekapExportController::class)->name('rekap.export');
    Route::middleware('role:admin')->prefix('pengaturan')->name('settings.')->group(function () {
        Route::get('/', fn () => redirect()->route('settings.pengguna'))->name('index');

        Route::get('/pengguna', [ModulePageController::class, 'pengguna'])->name('pengguna');
        Route::get('/pengguna/tambah', [ModulePageController::class, 'buatPengguna'])->name('pengguna.create');
        Route::post('/pengguna', [ModulePageController::class, 'simpanPengguna'])->name('pengguna.store');
        Route::get('/pengguna/{user}/edit', [ModulePageController::class, 'editPengguna'])->name('pengguna.edit');
        Route::put('/pengguna/{user}', [ModulePageController::class, 'updatePengguna'])->name('pengguna.update');
        Route::post('/pengguna/{user}/toggle-status', [ModulePageController::class, 'toggleStatusPengguna'])->name('pengguna.toggle-status');
        Route::delete('/pengguna/{user}', [ModulePageController::class, 'hapusPengguna'])->name('pengguna.destroy');
        Route::get('/pejabat-penandatangan', [ModulePageController::class, 'pejabatPenandatangan'])->name('pejabat-penandatangan');
        // Form tambah pejabat penandatangan; hanya Admin yang dapat membuka dan menyimpan data.
        Route::get('/pejabat-penandatangan/tambah', [PejabatController::class, 'create'])->name('pejabat-penandatangan.create');
        Route::post('/pejabat-penandatangan', [PejabatController::class, 'store'])->name('pejabat-penandatangan.store');

        Route::get('/pejabat-penandatangan/{pejabat}/edit', [PejabatController::class, 'edit'])->name('pejabat-penandatangan.edit');
        Route::put('/pejabat-penandatangan/{pejabat}', [PejabatController::class, 'update'])->name('pejabat-penandatangan.update');
        Route::post('/pejabat-penandatangan/{pejabat}/toggle-status', [PejabatController::class, 'toggleStatus'])->name('pejabat-penandatangan.toggle-status');
        Route::delete('/pejabat-penandatangan/{pejabat}', [PejabatController::class, 'destroy'])->name('pejabat-penandatangan.destroy');
        Route::get('/data-desa', [DesaController::class, 'show'])->name('data-desa');
        Route::patch('/data-desa', [DesaController::class, 'update'])->name('data-desa.update');
    });
});
