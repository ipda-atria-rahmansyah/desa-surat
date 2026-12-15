<?php

use PhpOffice\PhpWord\TemplateProcessor;

$file = 'storage/app/templates/surat/domisili/domisili_kepala_desa_working.docx';

$backup = 'storage/app/templates/surat/domisili/domisili_kepala_desa_before_nomor.docx';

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

$paragraph = $xpath->query('//w:p')->item(8);

if (trim($paragraph->textContent) !== 'Nomor : 271/Ds.Gnj/I/2026') {
    $zip->close();
    exit("Teks nomor tidak sesuai. Perubahan dibatalkan.\n");
}

$runs = $xpath->query('./w:r', $paragraph);

if ($runs->length !== 4) {
    $zip->close();
    exit("Struktur run tidak sesuai.\n");
}

$values = [];

foreach ($runs as $run) {
    $value = '';

    foreach ($xpath->query('.//w:t', $run) as $node) {
        $value .= $node->nodeValue;
    }

    $values[] = $value;
}

if ($values !== ['Nomor', ' : 271/', 'Ds.Gnj', '/I/2026']) {
    $zip->close();
    exit("Isi run tidak sesuai. Perubahan dibatalkan.\n");
}

$xpath->query('.//w:t', $runs->item(1))->item(0)->nodeValue = ' : ${nomor_surat}';
$xpath->query('.//w:t', $runs->item(2))->item(0)->nodeValue = '';
$xpath->query('.//w:t', $runs->item(3))->item(0)->nodeValue = '';

$zip->addFromString('word/document.xml', $dom->saveXML());
$zip->close();

require 'vendor/autoload.php';

$template = new TemplateProcessor($file);

echo "Placeholder terdeteksi:\n";
print_r($template->getVariables());

echo "\nCheckpoint: $backup\n";
