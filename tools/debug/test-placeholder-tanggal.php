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

    if (! str_starts_with($text, 'Tempat/Tgl Lahir:')) {
        continue;
    }

    $runs = $xpath->query('.//w:r', $paragraph);

    $first = null;
    $second = null;

    foreach ($runs as $run) {
        $runText = '';

        foreach ($xpath->query('.//w:t', $run) as $node) {
            $runText .= $node->nodeValue;
        }

        if ($runText === ', 16-06-19') {
            $first = $run;
        } elseif ($runText === '45') {
            $second = $run;
        }
    }

    if ($first && $second) {
        $firstText = $xpath->query('.//w:t', $first)->item(0);
        $secondText = $xpath->query('.//w:t', $second)->item(0);

        $firstText->nodeValue = ', ${tanggal_lahir}';
        $secondText->nodeValue = '';

        $found = true;
    }

    break;
}

if (! $found) {
    $zip->close();
    exit("Struktur tanggal lahir tidak ditemukan. File tidak diubah.\n");
}

$zip->addFromString('word/document.xml', $dom->saveXML());
$zip->close();

$template = new TemplateProcessor($file);

echo "Placeholder berhasil dipasang.\n";
print_r($template->getVariables());
