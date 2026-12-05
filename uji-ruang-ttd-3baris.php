<?php

$source = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_preview_3baris_ttdfix.docx';

$output = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_preview_3baris_ttd_3baris.docx';

if (!copy($source, $output)) {
    die("Gagal membuat salinan pengujian\n");
}

$zip = new ZipArchive();

if ($zip->open($output) !== true) {
    die("Gagal membuka DOCX\n");
}

$dom = new DOMDocument();
$dom->preserveWhiteSpace = true;
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$table = $xpath->query('//w:tbl')->item(1);
$row = $xpath->query('./w:tr', $table)->item(0);
$signatureCell = $xpath->query('./w:tc', $row)->item(2);

$emptyParagraphs = [];

foreach ($xpath->query('./w:p', $signatureCell) as $paragraph) {
    $text = '';

    foreach ($xpath->query('.//w:t', $paragraph) as $node) {
        $text .= $node->nodeValue;
    }

    if (trim($text) === '') {
        $emptyParagraphs[] = $paragraph;
    }
}

echo "Jumlah paragraf kosong awal: " . count($emptyParagraphs) . "\n";

if (count($emptyParagraphs) !== 4) {
    die("Jumlah paragraf kosong tidak sesuai. Tidak ada perubahan.\n");
}

// Hapus satu paragraf kosong, sisakan tiga.
$emptyParagraphs[0]->parentNode->removeChild($emptyParagraphs[0]);

$zip->addFromString('word/document.xml', $dom->saveXML());
$zip->close();

echo "Berhasil menyisakan 3 paragraf kosong.\n";
echo "File: $output\n";

