<?php

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_preview_3baris_ttd_3baris.docx';

$zip = new ZipArchive();
$zip->open($file);

$dom = new DOMDocument();
$dom->preserveWhiteSpace = true;
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$body = $xpath->query('//w:body')->item(0);

foreach ($body->childNodes as $index => $node) {
    if ($node->localName === 'tbl') {
        echo "\nELEMEN $index: TABEL\n";
    } elseif ($node->localName === 'p') {
        $text = '';

        foreach ($xpath->query('.//w:t', $node) as $item) {
            $text .= $item->nodeValue;
        }

        echo "\nELEMEN $index: PARAGRAF [$text]\n";
        echo $dom->saveXML($node) . "\n";
    } else {
        echo "\nELEMEN $index: " . $node->localName . "\n";
    }
}

$zip->close();

