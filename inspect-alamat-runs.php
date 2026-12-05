<?php

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

$zip = new ZipArchive();
$zip->open($file);

$dom = new DOMDocument();
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$paragraphs = $xpath->query('//w:p');

foreach ([18, 19] as $index) {
    $paragraph = $paragraphs->item($index);

    echo "\nPARAGRAF INDEX $index\n";

    $runs = $xpath->query('./w:r', $paragraph);

    foreach ($runs as $runIndex => $run) {
        $text = '';

        foreach ($xpath->query('.//w:t', $run) as $node) {
            $text .= $node->nodeValue;
        }

        echo "RUN $runIndex: [$text]\n";
    }
}

$zip->close();

