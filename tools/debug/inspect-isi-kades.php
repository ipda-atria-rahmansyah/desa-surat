<?php

$file = 'storage/app/templates/surat/domisili/domisili_kepala_desa_working.docx';

$zip = new ZipArchive();
$zip->open($file);

$dom = new DOMDocument();
$dom->preserveWhiteSpace = true;
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

foreach ($xpath->query('//w:p') as $index => $paragraph) {
    $text = trim($paragraph->textContent);

    if (
        str_contains($text, '271/') ||
        str_contains($text, '123456') ||
        str_contains($text, 'Justin') ||
        str_contains($text, 'November') ||
        str_contains($text, 'Kp') ||
        str_contains($text, 'Alamat') ||
        str_contains($text, 'NAMA')
    ) {
        echo "\nPARAGRAF INDEX $index: [$text]\n";

        foreach ($xpath->query('./w:r', $paragraph) as $runIndex => $run) {
            $value = '';

            foreach ($xpath->query('.//w:t', $run) as $node) {
                $value .= $node->nodeValue;
            }

            echo "RUN $runIndex: [$value]\n";
        }
    }
}

$zip->close();

