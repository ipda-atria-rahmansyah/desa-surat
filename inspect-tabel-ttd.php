<?php

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_preview_3baris.docx';

$zip = new ZipArchive();
$zip->open($file);

$dom = new DOMDocument();
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$tables = $xpath->query('//w:tbl');

$table = $tables->item(1);

if (!$table) {
    die("Tabel tanda tangan tidak ditemukan\n");
}

foreach ($xpath->query('./w:tr', $table) as $rowIndex => $row) {
    echo "\nBARIS TABEL $rowIndex\n";

    $properties = $xpath->query('./w:trPr', $row)->item(0);

    if ($properties) {
        echo "PROPERTI: " . $dom->saveXML($properties) . "\n";
    } else {
        echo "PROPERTI: tidak ada\n";
    }

    foreach ($xpath->query('.//w:p', $row) as $paragraph) {
        $text = '';

        foreach ($xpath->query('.//w:t', $paragraph) as $node) {
            $text .= $node->nodeValue;
        }

        if (trim($text) !== '') {
            echo "TEKS: [$text]\n";
        }
    }
}

$zip->close();

