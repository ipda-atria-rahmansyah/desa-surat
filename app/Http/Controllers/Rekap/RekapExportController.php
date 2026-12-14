<?php

namespace App\Http\Controllers\Rekap;

use App\Http\Requests\Rekap\ExportRekapRequest;
use App\Support\Rekap\RekapData;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyediakan unduhan CSV rekapitulasi berdasarkan filter yang tervalidasi.
 *
 * Controller ini hanya mengirim agregasi resmi dari RekapData sehingga angka
 * pada ekspor tidak dapat dipalsukan melalui hidden input atau query tambahan.
 */
class RekapExportController
{
    /**
     * Mengunduh detail rekap sebagai CSV tanpa membawa data pribadi warga.
     *
     * @param  ExportRekapRequest  $request  Filter ekspor yang tervalidasi.
     * @param  RekapData  $rekapData  Sumber agregasi resmi rekap.
     * @return StreamedResponse Respons CSV yang di-stream ke browser.
     */
    public function __invoke(ExportRekapRequest $request, RekapData $rekapData): StreamedResponse
    {
        $filters = $request->validated();
        $data = $rekapData->all($filters);
        $filename = 'rekapitulasi-surat-'.($filters['tahun'] ?? now('Asia/Jakarta')->year).'.csv';

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Kategori Surat', 'Jumlah', 'Persentase']);

            foreach ($data['detail'] as $row) {
                fputcsv($handle, [$row['label'], $row['jumlah'], $row['persentase'].'%']);
            }

            fputcsv($handle, ['Total', $data['total'], $data['total'] > 0 ? '100%' : '0%']);
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
