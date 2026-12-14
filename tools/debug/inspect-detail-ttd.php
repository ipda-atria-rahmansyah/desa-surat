<?php

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_preview_3baris_ttdfix.docx';

$zip = new ZipArchive();
$zip->open($file);

$dom = new DOMDocument();
$dom->preserveWhiteSpace = true;
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$table = $xpath->query('//w:tbl')->item(1);

echo "=== PROPERTI TABEL ===\n";
echo $dom->saveXML($xpath->query('./w:tblPr', $table)->item(0));

$row = $xpath->query('./w:tr', $table)->item(0);

echo "\n=== PROPERTI BARIS ===\n";
echo $dom->saveXML($xpath->query('./w:trPr', $row)->item(0));

foreach ($xpath->query('./w:tc', $row) as $cellIndex => $cell) {
    echo "\n=== SEL $cellIndex ===\n";

    $tcPr = $xpath->query('./w:tcPr', $cell)->item(0);

    if ($tcPr) {
        echo $dom->saveXML($tcPr);
    }

    foreach ($xpath->query('./w:p', $cell) as $paragraphIndex => $paragraph) {
        $text = '';

        foreach ($xpath->query('.//w:t', $paragraph) as $node) {
            $text .= $node->nodeValue;
        }

        echo "\nPARAGRAF $paragraphIndex: [$text]\n";

        $pPr = $xpath->query('./w:pPr', $paragraph)->item(0);

        if ($pPr) {
            echo $dom->saveXML($pPr);
        }
    }
}

$zip->close();

