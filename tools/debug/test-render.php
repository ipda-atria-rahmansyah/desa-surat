<?php

use PhpOffice\PhpWord\TemplateProcessor;

require 'vendor/autoload.php';

$source = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';
$output = 'storage/app/templates/surat/domisili/preview_test_nik.docx';

$template = new TemplateProcessor($source);

$template->setValue('nik', '3200000000000001');
$template->saveAs($output);

echo 'Preview berhasil dibuat: '.$output.PHP_EOL;
