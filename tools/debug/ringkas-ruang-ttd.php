<?php

$source = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_preview_3baris_ttdfix.docx';

$output = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_preview_3baris_ttd_ringkas.docx';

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
$cells = $xpath->query('./w:tc', $row);

$signatureCell = $cells->item(2);

if (!$signatureCell) {
    die("Sel tanda tangan tidak ditemukan\n");
}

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
    die("Jumlah paragraf kosong tidak sesuai. Tidak ada perubahan lanjutan.\n");
}

// Hapus dua paragraf kosong, sisakan dua untuk ruang tanda tangan.
for ($i = 0; $i < 2; $i++) {
    $paragraph = $emptyParagraphs[$i];
    $paragraph->parentNode->removeChild($paragraph);
}

$zip->addFromString('word/document.xml', $dom->saveXML());
$zip->close();

echo "Dua paragraf kosong berhasil dihapus.\n";
echo "Sisa ruang paragraf kosong: 2\n";
echo "File: $output\n";

