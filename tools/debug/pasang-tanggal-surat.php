<?php

use PhpOffice\PhpWord\TemplateProcessor;

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

$backup = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_before_tanggal.docx';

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
$paragraph = $paragraphs->item(31);

if (trim($paragraph->textContent) !== 'Gunajaya, 5 November 2025') {
    $zip->close();
    exit("Teks tanggal tidak sesuai. Perubahan dibatalkan.\n");
}

$runs = $xpath->query('./w:r', $paragraph);

if ($runs->length !== 2) {
    $zip->close();
    exit("Struktur run tidak sesuai. Perubahan dibatalkan.\n");
}

$run0 = '';
$run1 = '';

foreach ($xpath->query('.//w:t', $runs->item(0)) as $node) {
    $run0 .= $node->nodeValue;
}

foreach ($xpath->query('.//w:t', $runs->item(1)) as $node) {
    $run1 .= $node->nodeValue;
}

if ($run0 !== 'Gunajaya' || $run1 !== ', 5 November 2025') {
    $zip->close();
    exit("Isi run tidak sesuai. Perubahan dibatalkan.\n");
}

$target = $xpath->query('.//w:t', $runs->item(1))->item(0);
$target->nodeValue = ', ${tanggal_surat}';

if (! $zip->addFromString('word/document.xml', $dom->saveXML())) {
    $zip->close();
    exit("Gagal menyimpan XML.\n");
}

$zip->close();

require 'vendor/autoload.php';

$template = new TemplateProcessor($file);

echo "Placeholder terdeteksi:\n";
print_r($template->getVariables());

echo "\nCheckpoint: $backup\n";
