<?php

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

$zip = new ZipArchive();
$zip->open($file);

$dom = new DOMDocument();
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

foreach ($xpath->query('//w:p') as $paragraph) {
    $text = '';

    foreach ($xpath->query('.//w:t', $paragraph) as $node) {
        $text .= $node->nodeValue;
    }

    if (str_starts_with($text, 'Status perkawinan:')) {
        echo "PARAGRAF: $text\n";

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

