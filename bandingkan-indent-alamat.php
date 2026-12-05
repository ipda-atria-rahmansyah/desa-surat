<?php

$files = [
    'AN KEPALA DESA' => 'storage/app/templates/surat/domisili/domisili_atas_nama_kepala_desa_working.docx',
    'KEPALA DESA' => 'storage/app/templates/surat/domisili/domisili_kepala_desa_working.docx',
];

foreach ($files as $label => $file) {
    echo "\n========== $label ==========\n";

    $zip = new ZipArchive();
    $zip->open($file);

    $dom = new DOMDocument();
    $dom->preserveWhiteSpace = true;
    $dom->loadXML($zip->getFromName('word/document.xml'));
    $zip->close();

    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

    $paragraphs = $xpath->query('//w:p');

    foreach ([18, 19] as $index) {
        $paragraph = $paragraphs->item($index);

        echo "\nPARAGRAF $index: " . trim($paragraph->textContent) . "\n";

        $pPr = $xpath->query('./w:pPr', $paragraph)->item(0);

        if ($pPr) {
            echo $dom->saveXML($pPr) . "\n";
        } else {
            echo "Tidak ada pengaturan pPr.\n";
        }
    }
}
