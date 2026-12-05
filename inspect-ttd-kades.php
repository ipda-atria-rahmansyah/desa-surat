<?php

$file = 'storage/app/templates/surat/domisili/domisili_kepala_desa_working.docx';

$zip = new ZipArchive();

if ($zip->open($file) !== true) {
    exit("Gagal membuka DOCX.\n");
}

$dom = new DOMDocument();
$dom->preserveWhiteSpace = true;
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$paragraphs = $xpath->query('//w:p');

foreach ($paragraphs as $index => $paragraph) {
    $text = trim($paragraph->textContent);

    if (
        str_contains($text, 'NAMA') ||
        str_contains($text, 'Kepala Desa') ||
        str_contains($text, 'NIPD')
    ) {
        echo "\nPARAGRAF INDEX $index: [$text]\n";

        $runs = $xpath->query('./w:r', $paragraph);

        foreach ($runs as $runIndex => $run) {
            $value = '';

            foreach ($xpath->query('.//w:t', $run) as $node) {
                $value .= $node->nodeValue;
            }

            echo "RUN $runIndex: [$value]\n";
        }
    }
}

$zip->close();

