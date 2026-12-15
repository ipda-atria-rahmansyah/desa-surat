<?php

use PhpOffice\PhpWord\TemplateProcessor;

require 'vendor/autoload.php';

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_alamat_test.docx';

$zip = new ZipArchive;

if ($zip->open($file) !== true) {
    exit("Gagal membuka DOCX\n");
}

$dom = new DOMDocument;
$dom->preserveWhiteSpace = true;
$dom->formatOutput = false;
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$paragraphs = $xpath->query('//w:p');

$alamatParagraph = $paragraphs->item(18);
$lanjutanParagraph = $paragraphs->item(19);

if (! $alamatParagraph || ! $lanjutanParagraph) {
    exit("Paragraf alamat tidak ditemukan\n");
}

// Pertahankan label Alamat dan tab aslinya.
// Hapus seluruh run setelah tab, lalu buat placeholder.
$runs = $xpath->query('./w:r', $alamatParagraph);

$foundTab = false;

foreach ($runs as $run) {
    if ($xpath->query('./w:tab', $run)->length > 0) {
        $foundTab = true;

        continue;
    }

    if ($foundTab) {
        $run->parentNode->removeChild($run);
    }
}

if (! $foundTab) {
    exit("Tab setelah label Alamat tidak ditemukan\n");
}

// Tambahkan placeholder dengan format run yang sama.
$run = $dom->createElementNS(
    'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'w:r'
);

$rPr = $dom->createElementNS(
    'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'w:rPr'
);

$rFonts = $dom->createElementNS(
    'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'w:rFonts'
);
$rFonts->setAttributeNS(
    'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'w:asciiTheme',
    'majorHAnsi'
);
$rFonts->setAttributeNS(
    'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'w:hAnsiTheme',
    'majorHAnsi'
);

$size = $dom->createElementNS(
    'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'w:sz'
);
$size->setAttributeNS(
    'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'w:val',
    '24'
);

$sizeCs = $dom->createElementNS(
    'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'w:szCs'
);
$sizeCs->setAttributeNS(
    'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'w:val',
    '24'
);

$rPr->appendChild($rFonts);
$rPr->appendChild($size);
$rPr->appendChild($sizeCs);
$run->appendChild($rPr);

$text = $dom->createElementNS(
    'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
    'w:t',
    '${alamat}'
);
$run->appendChild($text);
$alamatParagraph->appendChild($run);

// Hanging indent: baris lanjutan sejajar dengan awal isi alamat.
// Nilai 3165 mengikuti posisi tab asli.
$pPr = $xpath->query('./w:pPr', $alamatParagraph)->item(0);

$indent = $xpath->query('./w:ind', $pPr)->item(0);

if (! $indent) {
    $indent = $dom->createElementNS(
        'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
        'w:ind'
    );
    $pPr->appendChild($indent);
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

// Kosongkan teks paragraf kedua, tetapi pertahankan properti paragraf.
foreach ($xpath->query('.//w:t', $lanjutanParagraph) as $node) {
    $node->nodeValue = '';
}

$zip->addFromString('word/document.xml', $dom->saveXML());
$zip->close();

echo "Placeholder alamat berhasil dipasang.\n";

$processor = new TemplateProcessor($file);

echo "Variabel template:\n";
print_r($processor->getVariables());
