<?php

use PhpOffice\PhpWord\TemplateProcessor;

require 'vendor/autoload.php';

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

$zip = new ZipArchive;

if ($zip->open($file) !== true) {
    exit("Gagal membuka DOCX.\n");
}

$dom = new DOMDocument;
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$found = false;

foreach ($xpath->query('//w:p') as $paragraph) {
    $text = '';

    foreach ($xpath->query('.//w:t', $paragraph) as $node) {
        $text .= $node->nodeValue;
    }

    if (! str_starts_with($text, 'Jenis Kelamin:')) {
        continue;
    }

    foreach ($xpath->query('.//w:r', $paragraph) as $run) {
        $runText = '';

        foreach ($xpath->query('.//w:t', $run) as $node) {
            $runText .= $node->nodeValue;
        }

        if ($runText === ': Laki-') {
            $xpath->query('.//w:t', $run)->item(0)->nodeValue = ': ${jenis_kelamin}';
            $found = true;
        } elseif ($runText === 'laki') {
            $xpath->query('.//w:t', $run)->item(0)->nodeValue = '';
        }
    }

    break;
}

if (! $found) {
    $zip->close();
    exit("Struktur Jenis Kelamin tidak ditemukan.\n");
}

$zip->addFromString('word/document.xml', $dom->saveXML());
$zip->close();

$template = new TemplateProcessor($file);

echo "Placeholder berhasil dipasang.\n";
print_r($template->getVariables());
