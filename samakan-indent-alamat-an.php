<?php

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';
$backup = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_before_indent_alamat.docx';

if (!copy($file, $backup)) {
    exit("Gagal membuat checkpoint.\n");
}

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
$paragraph = $paragraphs->item(19);
$runs = $xpath->query('./w:r', $paragraph);
$nodes = $xpath->query('.//w:t', $runs->item(0));

if ($nodes->length < 1 || $nodes->item(0)->nodeValue !== '${alamat_baris_2}') {
    $zip->close();
    exit("Pemeriksaan gagal. File tidak diubah.\n");
}

$nodes->item(0)->nodeValue = '  ${alamat_baris_2}';
$nodes->item(0)->setAttributeNS(
    'http://www.w3.org/XML/1998/namespace',
    'xml:space',
    'preserve'
);

if (!$zip->addFromString('word/document.xml', $dom->saveXML())) {
    $zip->close();
    exit("Gagal menulis XML.\n");
}

if (!$zip->close()) {
    exit("Gagal menyimpan DOCX.\n");
}

echo "BERHASIL: Dua spasi ditambahkan sebelum alamat baris kedua.\n";
echo "Checkpoint: $backup\n";

