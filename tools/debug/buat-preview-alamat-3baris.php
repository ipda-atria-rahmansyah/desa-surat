<?php

use PhpOffice\PhpWord\TemplateProcessor;

require 'vendor/autoload.php';

$source = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_test.docx';

$output = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_preview_3baris.docx';

$processor = new TemplateProcessor($source);

$processor->setValue(
    'alamat',
    'Kp. Pameungpeuk RT 007 RW 003 Desa Gunajaya Kecamatan Manonjaya Kabupaten Tasikmalaya Provinsi Jawa Barat, Blok Utara Nomor Rumah 125, dekat Jalan Raya Manonjaya, wilayah pemukiman Pameungpeuk'
);

$processor->saveAs($output);

echo "Preview alamat panjang berhasil dibuat.\n";
echo "File: $output\n";
echo 'Ukuran: '.filesize($output)." bytes\n";
