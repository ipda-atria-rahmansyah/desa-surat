<?php

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

$zip = new ZipArchive();
$zip->open($file);

$dom = new DOMDocument();
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

foreach ($xpath->query('//w:p') as $index => $paragraph) {
    if ($index === 18 || $index === 19) {
        echo "\nPARAGRAF $index\n";

        $pPr = $xpath->query('./w:pPr', $paragraph)->item(0);

        if ($pPr) {
            echo $dom->saveXML($pPr) . "\n";
        } else {
            echo "Tidak ada pengaturan pPr\n";
        }
    }
}

$zip->close();

