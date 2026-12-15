<?php

use PhpOffice\PhpWord\TemplateProcessor;

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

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
$paragraph = $paragraphs->item(19);

$runs = $xpath->query('./w:r', $paragraph);

if ($runs->length !== 8) {
    $zip->close();
    exit("Struktur run tidak sesuai. Perubahan dibatalkan.\n");
}

$firstText = $xpath->query('.//w:t', $runs->item(0));

if (! $firstText->length || trim($firstText->item(0)->nodeValue) !== '') {
    $zip->close();
    exit("Struktur paragraf tidak sesuai. Perubahan dibatalkan.\n");
}

// Pasang placeholder pada run pertama.
$firstText->item(0)->nodeValue = '${alamat_baris_2}';

// Kosongkan teks lama pada run berikutnya.
for ($i = 1; $i < 8; $i++) {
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
