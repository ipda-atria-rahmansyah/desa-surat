<?php

use PhpOffice\PhpWord\TemplateProcessor;

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

$backup = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_before_ttd.docx';

if (! copy($file, $backup)) {
    exit("Gagal membuat checkpoint.\n");
}

$zip = new ZipArchive;

if ($zip->open($file) !== true) {
    exit("Gagal membuka DOCX.\n");
}

$dom = new DOMDocument;
$dom->preserveWhiteSpace = true;
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$targets = [
    'Kaur TU dan Umum' => '${jabatan}',
    'NAMA KAUR TU' => '${nama_pejabat}',
    'NIPD. 88888888 06442122 0255' => 'NIPD. ${nip}',
];

foreach ($targets as $oldText => $newText) {
    $found = false;

    foreach ($xpath->query('//w:p') as $paragraph) {
        if (trim($paragraph->textContent) !== $oldText) {
            continue;
        }

        $runs = $xpath->query('./w:r', $paragraph);

        if ($runs->length !== 1) {
            $zip->close();
            exit("Struktur tidak sesuai untuk: $oldText\n");
        }

        $nodes = $xpath->query('.//w:t', $runs->item(0));

        if ($nodes->length !== 1 || $nodes->item(0)->nodeValue !== $oldText) {
            $zip->close();
            exit("Isi run tidak sesuai untuk: $oldText\n");
        }

        $nodes->item(0)->nodeValue = $newText;
        $found = true;
        break;
    }

    if (! $found) {
        $zip->close();
        exit("Teks tidak ditemukan: $oldText\n");
    }
}

$zip->addFromString('word/document.xml', $dom->saveXML());
$zip->close();

require 'vendor/autoload.php';

$template = new TemplateProcessor($file);

echo "Placeholder terdeteksi:\n";
print_r($template->getVariables());

echo "\nCheckpoint: $backup\n";
