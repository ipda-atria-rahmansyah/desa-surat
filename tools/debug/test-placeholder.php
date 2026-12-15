<?php

use PhpOffice\PhpWord\TemplateProcessor;

require 'vendor/autoload.php';

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

$zip = new ZipArchive;

if ($zip->open($file) !== true) {
    exit("Gagal membuka DOCX.\n");
}

$xml = $zip->getFromName('word/document.xml');

$dom = new DOMDocument;
$dom->loadXML($xml);

$xpath = new DOMXPath($dom);
$xpath->registerNamespace(
    'w',
    'http://schemas.openxmlformats.org/wordprocessingml/2006/main'
);

$found = false;

foreach ($xpath->query('//w:t') as $node) {
    if ($node->textContent === '12345656556565') {
        $node->nodeValue = '${nik}';
        $found = true;
        break;
    }
}

if (! $found) {
    $zip->close();
    exit("Teks NIK contoh tidak ditemukan. File tidak diubah.\n");
}

$zip->addFromString(
    'word/document.xml',
    $dom->saveXML()
);

$zip->close();

$template = new TemplateProcessor($file);

echo "Placeholder berhasil dipasang.\n";
print_r($template->getVariables());
