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

echo "JUMLAH ELEMEN BODY: " . $body->childNodes->length . "\n";

$last = $body->lastChild;

while ($last && $last->nodeType !== XML_ELEMENT_NODE) {
    $last = $last->previousSibling;
}

echo "\nELEMEN TERAKHIR:\n";
echo $dom->saveXML($last);

echo "\n\nPROPERTI SECTION DOKUMEN:\n";

$sections = $xpath->query('//w:sectPr');

foreach ($sections as $index => $section) {
    echo "\nSECTION " . ($index + 1) . ":\n";
    echo $dom->saveXML($section);
}

$zip->close();

