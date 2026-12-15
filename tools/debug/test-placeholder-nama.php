<?php

use PhpOffice\PhpWord\TemplateProcessor;

require 'vendor/autoload.php';

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

$zip = new ZipArchive;

if ($zip->open($file) !== true) {
    exit("Gagal membuka file DOCX.\n");
}

$xml = $zip->getFromName('word/document.xml');

$dom = new DOMDocument;
$dom->loadXML($xml);

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$nodes = $xpath->query('//w:t');

$found = false;

foreach ($nodes as $node) {
    if ($node->nodeValue === 'Justin') {
        $node->nodeValue = '${nama}';
        $found = true;
        break;
    }
}

if (! $found) {
    $zip->close();
    exit("Teks Justin tidak ditemukan. File tidak diubah.\n");
}

$zip->addFromString('word/document.xml', $dom->saveXML());
$zip->close();

$template = new TemplateProcessor($file);

echo "Placeholder berhasil dipasang.\n";
print_r($template->getVariables());
