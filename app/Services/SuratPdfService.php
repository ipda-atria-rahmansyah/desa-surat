<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\Process;

class SuratPdfService
{
    /**
     * Mengubah DOCX hasil generator menjadi PDF sementara.
     */

    /**
     * Mengubah DOCX hasil generator menjadi PDF sementara.
     */
    public function convertToPdf(string $docxPath): string
    {
        if (! is_file($docxPath)) {
            throw new RuntimeException('File DOCX sumber tidak ditemukan.');
        }

        $libreOfficePath = config('services.surat_document.libreoffice_path');
        $profilePath = config('services.surat_document.libreoffice_profile_path');

        if (! $libreOfficePath || ! is_file($libreOfficePath)) {
            throw new RuntimeException('Konfigurasi LibreOffice tidak valid.');
        }

        if (! $profilePath) {
            throw new RuntimeException('Lokasi profil LibreOffice belum dikonfigurasi.');
        }

        $tempDirectory = storage_path(
            'app/private/surat/tmp/' . Str::uuid()
        );

        File::ensureDirectoryExists($tempDirectory);
        File::ensureDirectoryExists($profilePath);

        $profileUri = 'file:///' . str_replace(
            '\\',
            '/',
            rtrim($profilePath, '\\/')
        );

        $pdfPath = $tempDirectory . DIRECTORY_SEPARATOR
            . pathinfo($docxPath, PATHINFO_FILENAME) . '.pdf';

        $command = escapeshellarg($libreOfficePath)
            . ' ' . escapeshellarg('-env:UserInstallation=' . $profileUri)
            . ' --headless --convert-to pdf --outdir '
            . escapeshellarg($tempDirectory)
            . ' ' . escapeshellarg($docxPath)
            . ' 2>&1';

        $output = [];
        $exitCode = 0;

        try {
            exec($command, $output, $exitCode);

            if (
                $exitCode !== 0 ||
                ! is_file($pdfPath) ||
                filesize($pdfPath) === 0
            ) {
                Log::error('Konversi LibreOffice gagal', [
                    'command' => $command,
                    'exit_code' => $exitCode,
                    'output' => $output,
                    'docx_exists' => is_file($docxPath),
                    'pdf_exists' => is_file($pdfPath),
                ]);

                throw new RuntimeException(
                    'LibreOffice tidak berhasil menghasilkan PDF.'
                );
            }

            return $pdfPath;

        } catch (\Throwable $exception) {
            File::deleteDirectory($tempDirectory);

            Log::error('Diagnostik kegagalan konversi PDF', [
                'exception' => $exception->getMessage(),
                'exit_code' => $exitCode,
                'output' => $output,
                'docx_path' => $docxPath,
                'profile_path' => $profilePath,
            ]);

            throw new RuntimeException(
                'Konversi dokumen ke PDF gagal. Silakan coba kembali.',
                previous: $exception
            );
        }
    }
    /**
     * Melindungi PDF menggunakan QPDF.
     */
    public function protectPdf(string $inputPath, string $outputPath): void
    {
        if (! is_file($inputPath)) {
            throw new RuntimeException('File PDF sumber tidak ditemukan.');
        }

        $qpdfPath = config('services.surat_document.qpdf_path');
        $ownerPassword = config('services.surat_document.owner_password');

        if (! $qpdfPath || ! is_file($qpdfPath)) {
            throw new RuntimeException('Konfigurasi QPDF tidak valid.');
        }

        if (! $ownerPassword || strlen($ownerPassword) < 32) {
            throw new RuntimeException('Password owner PDF belum dikonfigurasi dengan benar.');
        }

        File::ensureDirectoryExists(dirname($outputPath));

        $process = new Process([
            $qpdfPath,
            '--encrypt',
            '--user-password=',
            '--owner-password=-',
            '--bits=256',
            '--print=full',
            '--modify=none',
            '--extract=n',
            '--',
            $inputPath,
            $outputPath,
        ]);

        $process->setTimeout(120);

        try {
            $process->setInput($ownerPassword . "\n");
            $process->mustRun();

            if (! is_file($outputPath) || filesize($outputPath) === 0) {
                throw new RuntimeException('QPDF tidak menghasilkan PDF terlindungi.');
            }
        } catch (\Throwable $exception) {
            if (is_file($outputPath)) {
                File::delete($outputPath);
            }

            throw new RuntimeException(
                'Perlindungan PDF gagal. Silakan coba kembali.',
                previous: $exception
            );
        }
    }

    /**
     * Membuat PDF final yang terlindungi dan menghitung SHA-256.
     *
     * @return string Hash SHA-256 PDF final.
     */
    public function generateFinalPdf(string $docxPath, string $finalPath): string
    {
        $plainPdfPath = $this->convertToPdf($docxPath);

        $tempDirectory = dirname($plainPdfPath);
        $protectedTempPath = $finalPath . '.' . Str::uuid() . '.tmp.pdf';

        try {
            $this->protectPdf($plainPdfPath, $protectedTempPath);

            $hash = hash_file('sha256', $protectedTempPath);

            if ($hash === false) {
                throw new RuntimeException('Hash PDF gagal dihitung.');
            }

            File::ensureDirectoryExists(dirname($finalPath));

            if (is_file($finalPath)) {
                File::delete($finalPath);
            }

            if (! File::move($protectedTempPath, $finalPath)) {
                throw new RuntimeException('PDF final gagal disimpan.');
            }

            return $hash;
        } finally {
            File::deleteDirectory($tempDirectory);

            if (is_file($protectedTempPath)) {
                File::delete($protectedTempPath);
            }
        }
    }
}
