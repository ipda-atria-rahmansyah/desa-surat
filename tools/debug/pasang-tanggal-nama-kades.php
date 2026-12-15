<?php

use PhpOffice\PhpWord\TemplateProcessor;

$file = 'storage/app/templates/surat/domisili/domisili_kepala_desa_working.docx';

$backup = 'storage/app/templates/surat/domisili/domisili_kepala_desa_before_tanggal_nama.docx';

if (! copy($file, $backup)) {
    exit("Gagal membuat checkpoint.\n");
}

$zip = new ZipArchive;

if ($zip->open($file) !== true) {
    exit("Gagal membuka DOCX.\n");
}

$dom = new DOMDocument;
$dom->preserveWhiteSpace = true;
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$paragraphs = $xpath->query('//w:p');

$dateParagraph = $paragraphs->item(31);
$nameParagraph = $paragraphs->item(38);

if (trim($dateParagraph->textContent) !== 'Gunajaya, 5 November 2025') {
    $zip->close();
    exit("Teks tanggal tidak sesuai.\n");
}

$dateRuns = $xpath->query('./w:r', $dateParagraph);

if ($dateRuns->length !== 2) {
    $zip->close();
    exit("Struktur tanggal tidak sesuai.\n");
}

$dateValues = [];

foreach ($dateRuns as $run) {
    $value = '';

    foreach ($xpath->query('.//w:t', $run) as $node) {
        $value .= $node->nodeValue;
    }

    $dateValues[] = $value;
}

if ($dateValues !== ['Gunajaya', ', 5 November 2025']) {
    $zip->close();
    exit("Isi run tanggal tidak sesuai.\n");
}

if (trim($nameParagraph->textContent) !== 'NAMA KEPALA DESA,SP.') {
    $zip->close();
    exit("Teks nama pejabat tidak sesuai.\n");
}

$nameRuns = $xpath->query('./w:r', $nameParagraph);

if ($nameRuns->length !== 2) {
    $zip->close();
    exit("Struktur nama pejabat tidak sesuai.\n");
}

$nameValues = [];

foreach ($nameRuns as $run) {
    $value = '';

    foreach ($xpath->query('.//w:t', $run) as $node) {
        $value .= $node->nodeValue;
    }

    $nameValues[] = $value;
}

if ($nameValues !== ['NAMA KEPALA DESA', ',SP.']) {
    $zip->close();
    exit("Isi run nama pejabat tidak sesuai.\n");
}

$xpath->query('.//w:t', $dateRuns->item(1))->item(0)->nodeValue = ', ${tanggal_surat}';

$xpath->query('.//w:t', $nameRuns->item(0))->item(0)->nodeValue = '${nama_pejabat}';
$xpath->query('.//w:t', $nameRuns->item(1))->item(0)->nodeValue = '';

if (! $zip->addFromString('word/document.xml', $dom->saveXML())) {
    $zip->close();
    exit("Gagal menulis XML.\n");
}

if (! $zip->close()) {
    exit("Gagal menyimpan DOCX.\n");
}

require 'vendor/autoload.php';

$template = new TemplateProcessor($file);

echo "Placeholder terdeteksi:\n";
print_r($template->getVariables());

echo "\nCheckpoint: $backup\n";
