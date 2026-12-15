<?php

use PhpOffice\PhpWord\TemplateProcessor;

require 'vendor/autoload.php';

$source = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_test.docx';

$output = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_preview.docx';

if (! class_exists(TemplateProcessor::class)) {
    exit("TemplateProcessor tidak ditemukan\n");
}

$processor = new TemplateProcessor($source);

$processor->setValue(
    'alamat',
    'Kp. Pameungpeuk RT 007 RW 003 Desa Gunajaya Kecamatan Manonjaya Kabupaten Tasikmalaya Jawa Barat'
);

$processor->saveAs($output);

echo "Preview berhasil dibuat.\n";
echo "File: $output\n";
echo 'Ukuran: '.filesize($output)." bytes\n";
