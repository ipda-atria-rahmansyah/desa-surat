<?php

use PhpOffice\PhpWord\TemplateProcessor;

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_test.docx';

$zip = new ZipArchive;

if ($zip->open($file) !== true) {
    exit("Gagal membuka DOCX\n");
}

$dom = new DOMDocument;
$dom->preserveWhiteSpace = true;
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$paragraphs = $xpath->query('//w:p');

$alamatParagraph = $paragraphs->item(18);
$lanjutanParagraph = $paragraphs->item(19);

if (! $alamatParagraph || ! $lanjutanParagraph) {
    exit("Paragraf alamat tidak ditemukan\n");
}

// Pastikan pengaturan hanging indent berada pada urutan XML yang benar.
$pPr = $xpath->query('./w:pPr', $alamatParagraph)->item(0);
$indent = $xpath->query('./w:ind', $pPr)->item(0);
$rPr = $xpath->query('./w:rPr', $pPr)->item(0);

if (! $indent) {
    $indent = $dom->createElementNS(
        'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
        'w:ind'
    );
}

$indent->setAttributeNS(
    'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'w:left',
    '3165'
);

$indent->setAttributeNS(
    'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'w:hanging',
    '3165'
);

if ($indent->parentNode) {
    $indent->parentNode->removeChild($indent);
}

if ($rPr) {
    $pPr->insertBefore($indent, $rPr);
} else {
    $pPr->appendChild($indent);
}

// Hapus paragraf lanjutan yang sudah digantikan pembungkusan otomatis.
$lanjutanParagraph->parentNode->removeChild($lanjutanParagraph);

$zip->addFromString('word/document.xml', $dom->saveXML());
$zip->close();

echo "Struktur alamat berhasil dirapikan.\n";

$processor = new TemplateProcessor($file);
print_r($processor->getVariables());
