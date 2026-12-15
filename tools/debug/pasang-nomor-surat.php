<?php

use PhpOffice\PhpWord\TemplateProcessor;

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

$backup = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_before_nomor.docx';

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
$runs = $xpath->query('./w:r', $paragraph);

if ($runs->length !== 5) {
    $zip->close();
    exit("Struktur run tidak sesuai. Perubahan dibatalkan.\n");
}

$expected = ['Nomor', ' :', ' 271/', 'Ds.Gnj', '/I/2026'];

foreach ($expected as $i => $value) {
    $nodes = $xpath->query('.//w:t', $runs->item($i));
    $actual = '';

    foreach ($nodes as $node) {
        $actual .= $node->nodeValue;
    }

    if ($actual !== $value) {
        $zip->close();
        exit("Teks run $i tidak sesuai. Perubahan dibatalkan.\n");
    }
}

// Pasang placeholder pada run ketiga.
$target = $xpath->query('.//w:t', $runs->item(2))->item(0);
$target->nodeValue = '${nomor_surat}';

// Kosongkan dua run nomor berikutnya.
for ($i = 3; $i <= 4; $i++) {
    foreach ($xpath->query('.//w:t', $runs->item($i)) as $node) {
        $node->nodeValue = '';
    }
}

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
