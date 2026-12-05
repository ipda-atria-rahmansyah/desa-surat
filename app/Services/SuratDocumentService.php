<?php

namespace App\Services;

use App\Models\Surat;
use App\Models\SuratTemplate;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;

class SuratDocumentService
{
    /**
     * Memilih template berdasarkan pejabat penandatangan.
     */
    public function resolveTemplate(Surat $surat): SuratTemplate
    {
        $surat->loadMissing([
            'jenisSurat.template',
            'pejabat',
        ]);

        if (!$surat->pejabat) {
            throw new RuntimeException(
                'Pejabat penandatangan belum ditentukan.'
            );
        }

        $tipePenandatangan = mb_strtolower(
            trim($surat->pejabat->jabatan)
        ) === 'kepala desa'
            ? 'kepala_desa'
            : 'pejabat_lain';

        $template = $surat->jenisSurat
            ->template
            ->firstWhere('tipe_penandatangan', $tipePenandatangan);

        if (!$template) {
            throw new RuntimeException(
                'Template untuk jenis penandatangan ini tidak ditemukan.'
            );
        }

        if (
            $template->format !== 'docx' ||
            !Storage::disk('templates')->exists($template->file_template)
        ) {
            throw new RuntimeException(
                'File template DOCX tidak ditemukan atau format tidak didukung.'
            );
        }

        return $template;
    }

    /**
     * Membuat dokumen DOCX dari data surat.
     */
    public function generateDocx(Surat $surat): string
    {
        $surat->loadMissing([
            'warga',
            'pejabat',
            'jenisSurat.template',
        ]);

        $warga = $surat->warga;
        $pejabat = $surat->pejabat;

        if (!$warga || !$pejabat) {
            throw new RuntimeException(
                'Data warga atau pejabat tidak ditemukan.'
            );
        }

        $template = $this->resolveTemplate($surat);

        // Periksa data wajib warga.
        $requiredFields = [
            'nik' => $warga->nik,
            'nama_lengkap' => $warga->nama_lengkap,
            'tempat_lahir' => $warga->tempat_lahir,
            'tanggal_lahir' => $warga->tanggal_lahir,
            'jenis_kelamin' => $warga->jenis_kelamin,
            'status_perkawinan' => $warga->status_perkawinan,
            'pekerjaan' => $warga->pekerjaan,
            'alamat' => $warga->alamat,
            'tanggal_surat' => $surat->tanggal_surat,
        ];

        foreach ($requiredFields as $field => $value) {
            if ($value === null || trim((string) $value) === '') {
                throw new RuntimeException(
                    "Data wajib warga atau surat belum lengkap: {$field}."
                );
            }
        }

        // NIP wajib hanya untuk pejabat selain Kepala Desa.
        if (
            mb_strtolower(trim($pejabat->jabatan)) !== 'kepala desa' &&
            empty(trim((string) $pejabat->nip))
        ) {
            throw new RuntimeException(
                'NIP pejabat penandatangan belum diisi.'
            );
        }

        // Susun alamat baris kedua.
        $alamatTambahan = array_filter([
            $warga->rt ? 'RT ' . $warga->rt : null,
            $warga->rw ? 'RW ' . $warga->rw : null,
            $warga->kedusunan ? 'Dusun ' . $warga->kedusunan : null,
        ]);

        $alamatBaris2 = implode(' / ', $alamatTambahan);

        // Format tanggal dalam bahasa Indonesia.
        $tanggalLahir = Carbon::parse($warga->tanggal_lahir)
            ->locale('id')
            ->translatedFormat('d F Y');

        $tanggalSurat = Carbon::parse($surat->tanggal_surat)
            ->locale('id')
            ->translatedFormat('d F Y');

        // Siapkan nilai placeholder.
        $values = [
            'nomor_surat' => $surat->nomor_surat,
            'nik' => $warga->nik,
            'nama' => $warga->nama_lengkap,
            'tempat_lahir' => $warga->tempat_lahir,
            'tanggal_lahir' => $tanggalLahir,
            'jenis_kelamin' => $warga->jenis_kelamin,
            'status_perkawinan' => $warga->status_perkawinan,
            'pekerjaan' => $warga->pekerjaan,
            'alamat_baris_1' => $warga->alamat,
            'alamat_baris_2' => $alamatBaris2,
            'tanggal_surat' => $tanggalSurat,
            'jabatan' => $pejabat->jabatan,
            'nama_pejabat' => $pejabat->nama_pejabat,
            'nip' => $pejabat->nip ?? '',
        ];

        // Ambil file template.
        $templatePath = Storage::disk('templates')
            ->path($template->file_template);

        $processor = new TemplateProcessor($templatePath);

        foreach ($values as $key => $value) {
            $processor->setValue($key, (string) $value);
        }

        // Simpan hasil di penyimpanan privat.
        $outputDirectory = storage_path('app/private/surat/hasil');

        File::ensureDirectoryExists($outputDirectory);

        $outputPath = $outputDirectory
            . DIRECTORY_SEPARATOR
            . 'surat_' . $surat->getKey() . '.docx';

        $processor->saveAs($outputPath);

        if (!File::exists($outputPath)) {
            throw new RuntimeException(
                'Dokumen DOCX gagal dibuat.'
            );
        }

        return $outputPath;
    }
}
