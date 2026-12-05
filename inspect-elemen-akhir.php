<?php

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

$zip = new ZipArchive();
$zip->open($file);

$dom = new DOMDocument();
$dom->preserveWhiteSpace = true;
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$body = $xpath->query('//w:body')->item(0);

$elements = [];

foreach ($body->childNodes as $node) {
    if ($node->nodeType === XML_ELEMENT_NODE) {
        $elements[] = $node;
    }
}

$total = count($elements);

echo "JUMLAH ELEMEN: $total\n";

for ($i = max(0, $total - 5); $i < $total; $i++) {
    $node = $elements[$i];

    echo "\n====================================\n";
    echo "ELEMEN INDEX $i: " . $node->localName . "\n";
    echo "====================================\n";

    echo $dom->saveXML($node) . "\n";
}

$zip->close();

