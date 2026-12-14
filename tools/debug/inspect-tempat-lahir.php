<?php

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

$zip = new ZipArchive();
$zip->open($file);

$xml = $zip->getFromName('word/document.xml');

$dom = new DOMDocument();
$dom->loadXML($xml);

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$paragraphs = $xpath->query('//w:p');

foreach ($paragraphs as $paragraph) {
    $fullText = '';

    foreach ($xpath->query('.//w:t', $paragraph) as $node) {
        $fullText .= $node->nodeValue;
    }

    if (stripos($fullText, 'Tempat') !== false) {
        echo "PARAGRAF: $fullText\n";

        foreach ($xpath->query('.//w:r', $paragraph) as $index => $run) {
            $runText = '';

            foreach ($xpath->query('.//w:t', $run) as $node) {
                $runText .= $node->nodeValue;
            }

            echo "RUN $index: [$runText]\n";
        }
    }
}

$zip->close();

