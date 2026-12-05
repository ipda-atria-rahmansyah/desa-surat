<?php

$file = 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx';

$zip = new ZipArchive();

if ($zip->open($file) !== true) {
    exit("Gagal membuka DOCX.\n");
}

$dom = new DOMDocument();
$dom->preserveWhiteSpace = true;
$dom->loadXML($zip->getFromName('word/document.xml'));

$xpath = new DOMXPath($dom);
$xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

$paragraphs = $xpath->query('//w:body/w:p');

$target = null;

foreach ($paragraphs as $paragraph) {
    $text = trim($paragraph->textContent);

    if ($text === '' && $paragraph->isSameNode($paragraphs->item($paragraphs->length - 1))) {
        $target = $paragraph;
    }
}

if (!$target) {
    // Ambil paragraf terakhir sebelum section properties.
    $body = $xpath->query('//w:body')->item(0);
    $children = [];

    foreach ($body->childNodes as $node) {
        if ($node->nodeType === XML_ELEMENT_NODE) {
            $children[] = $node;
        }
    }

    $lastParagraph = $children[count($children) - 2] ?? null;

    if ($lastParagraph && $lastParagraph->localName === 'p') {
        $target = $lastParagraph;
    }
}

if (!$target) {
    $zip->close();
    exit("Paragraf setelah tabel tidak ditemukan.\n");
}

$w = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

$pPr = $xpath->query('./w:pPr', $target)->item(0);

if (!$pPr) {
    $pPr = $dom->createElementNS($w, 'w:pPr');
    $target->insertBefore($pPr, $target->firstChild);
}

$spacing = $xpath->query('./w:spacing', $pPr)->item(0);

if (!$spacing) {
    $spacing = $dom->createElementNS($w, 'w:spacing');
    $pPr->insertBefore($spacing, $pPr->firstChild);
}

$spacing->setAttributeNS($w, 'w:before', '0');
$spacing->setAttributeNS($w, 'w:after', '0');
$spacing->setAttributeNS($w, 'w:line', '20');
$spacing->setAttributeNS($w, 'w:lineRule', 'exact');

$rPr = $xpath->query('./w:rPr', $pPr)->item(0);

if (!$rPr) {
    $rPr = $dom->createElementNS($w, 'w:rPr');
    $pPr->appendChild($rPr);
}

foreach (['sz', 'szCs'] as $name) {
    $size = $xpath->query('./w:' . $name, $rPr)->item(0);

    if (!$size) {
        $size = $dom->createElementNS($w, 'w:' . $name);
        $rPr->appendChild($size);
    }

    $size->setAttributeNS($w, 'w:val', '2');
}

$zip->addFromString('word/document.xml', $dom->saveXML());
$zip->close();

echo "Paragraf wajib setelah tabel berhasil diatur menjadi 1 pt.\n";

