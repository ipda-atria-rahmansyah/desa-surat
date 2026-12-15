<?php

use PhpOffice\PhpWord\TemplateProcessor;

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

// Buat checkpoint sebelum perubahan.
$backup = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_before_alamat.docx';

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

$paragraph = $xpath->query('//w:p')->item(18);
$runs = $xpath->query('./w:r', $paragraph);

if ($runs->length !== 9) {
    $zip->close();
    exit("Struktur run tidak sesuai. Perubahan dibatalkan.\n");
}

$firstText = $xpath->query('.//w:t', $runs->item(2));

if (! $firstText->length || $firstText->item(0)->nodeValue !== 'Kp') {
    $zip->close();
    exit("Teks awal tidak sesuai. Perubahan dibatalkan.\n");
}

$firstText->item(0)->nodeValue = '${alamat_baris_1}';

for ($i = 3; $i <= 8; $i++) {
    foreach ($xpath->query('.//w:t', $runs->item($i)) as $node) {
        $node->nodeValue = '';
    }
}

$zip->addFromString('word/document.xml', $dom->saveXML());
$zip->close();

require 'vendor/autoload.php';

$template = new TemplateProcessor($file);

echo "Placeholder terdeteksi:\n";
print_r($template->getVariables());

echo "\nCheckpoint berhasil dibuat: $backup\n";
