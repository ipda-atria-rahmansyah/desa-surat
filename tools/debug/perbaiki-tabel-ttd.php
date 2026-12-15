<?php

$source = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_preview_3baris.docx';

$output = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_preview_3baris_ttdfix.docx';

if (! copy($source, $output)) {
    exit("Gagal membuat salinan pengujian\n");
}

$zip = new ZipArchive;

if ($zip->open($output) !== true) {
    exit("Gagal membuka DOCX\n");
}

$dom = new DOMDocument;
$dom->preserveWhiteSpace = true;
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$tables = $xpath->query('//w:tbl');
$table = $tables->item(1);

if (! $table) {
    exit("Tabel tanda tangan tidak ditemukan\n");
}

$row = $xpath->query('./w:tr', $table)->item(0);

if (! $row) {
    exit("Baris tanda tangan tidak ditemukan\n");
}

$trPr = $xpath->query('./w:trPr', $row)->item(0);

if (! $trPr) {
    $trPr = $dom->createElementNS(
        'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
        'w:trPr'
    );

    $row->insertBefore($trPr, $row->firstChild);
}

$cantSplit = $xpath->query('./w:cantSplit', $trPr)->item(0);

if (! $cantSplit) {
    $cantSplit = $dom->createElementNS(
        'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
        'w:cantSplit'
    );

    $trPr->appendChild($cantSplit);
}

$zip->addFromString('word/document.xml', $dom->saveXML());
$zip->close();

echo "Pengaturan tabel tanda tangan berhasil ditambahkan.\n";
echo "File: $output\n";
