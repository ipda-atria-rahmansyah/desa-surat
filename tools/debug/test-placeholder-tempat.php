<?php

use PhpOffice\PhpWord\TemplateProcessor;

require 'vendor/autoload.php';

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

$zip = new ZipArchive;
$zip->open($file);

$xml = $zip->getFromName('word/document.xml');

$dom = new DOMDocument;
$dom->loadXML($xml);

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$found = false;

foreach ($xpath->query('//w:p') as $paragraph) {
    $text = '';

    foreach ($xpath->query('.//w:t', $paragraph) as $node) {
        $text .= $node->nodeValue;
    }

    if (str_starts_with($text, 'Tempat/Tgl Lahir:')) {
        foreach ($xpath->query('.//w:t', $paragraph) as $node) {
            if ($node->nodeValue === 'Tasikmalaya') {
                $node->nodeValue = '${tempat_lahir}';
                $found = true;
                break;
            }
        }
    }

    if ($found) {
        break;
    }
}

if (! $found) {
    $zip->close();
    exit("Tempat lahir tidak ditemukan.\n");
}

$zip->addFromString('word/document.xml', $dom->saveXML());
$zip->close();

$template = new TemplateProcessor($file);

echo "Placeholder berhasil dipasang.\n";
print_r($template->getVariables());
