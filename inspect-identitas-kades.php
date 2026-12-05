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

$keywords = [
    '123456',
    'Justin',
    'Tempat',
    'Jenis Kelamin',
    'Status',
    'Pekerjaan',
    'Alamat',
    'Kecamatan Manonjaya',
];

foreach ($xpath->query('//w:p') as $index => $paragraph) {
    $text = trim($paragraph->textContent);

    foreach ($keywords as $keyword) {
        if (stripos($text, $keyword) !== false) {
            echo "\nPARAGRAF INDEX $index: [$text]\n";

            foreach ($xpath->query('./w:r', $paragraph) as $runIndex => $run) {
                $value = '';

                foreach ($xpath->query('.//w:t', $run) as $node) {
                    $value .= $node->nodeValue;
                }

                echo "RUN $runIndex: [$value]\n";
            }

            break;
        }
    }
}

$zip->close();

