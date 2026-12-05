<?php

require 'vendor/autoload.php';

$files = [
    'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa.docx',
    'storage/app/templates/surat/domisili/domisili_kepala_desa.docx',
];

foreach ($files as $file) {
    echo PHP_EOL . "========================================" . PHP_EOL;
    echo "FILE: " . basename($file) . PHP_EOL;
    echo "========================================" . PHP_EOL;

    $zip = new ZipArchive();

    if ($zip->open($file) !== true) {
        echo "Gagal membuka file." . PHP_EOL;
        continue;
    }

    $xml = $zip->getFromName('word/document.xml');
    $dom = new DOMDocument();
    $dom->loadXML($xml);

    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace(
        'w',
        'http://schemas.openxmlformats.org/wordprocessingml/2006/main'
    );

    foreach ($xpath->query('//w:body//w:p') as $paragraph) {
        $texts = [];

        foreach ($xpath->query('.//w:t', $paragraph) as $text) {
            $texts[] = $text->textContent;
        }

        $line = implode('', $texts);

        if (trim($line) !== '') {
            echo $line . PHP_EOL;
        }
    }

    $zip->close();
}
