<?php

use PhpOffice\PhpWord\TemplateProcessor;

$file = 'storage/app/templates/surat/domisili/domisili_kepala_desa_working.docx';
$backup = 'storage/app/templates/surat/domisili/domisili_kepala_desa_before_repair.docx';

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

$paragraphs = $xpath->query('//w:p');

function getRunValues($xpath, $paragraph)
{
    $values = [];

    foreach ($xpath->query('./w:r', $paragraph) as $run) {
        $value = '';

        foreach ($xpath->query('.//w:t', $run) as $node) {
            $value .= $node->nodeValue;
        }

        $values[] = $value;
    }

    return $values;
}

function setRunValue($xpath, $paragraph, $index, $value)
{
    $runs = $xpath->query('./w:r', $paragraph);
    $nodes = $xpath->query('.//w:t', $runs->item($index));

    if ($nodes->length < 1) {
        throw new Exception('Run tidak memiliki elemen teks.');
    }

    $nodes->item(0)->nodeValue = $value;

    for ($i = 1; $i < $nodes->length; $i++) {
        $nodes->item($i)->nodeValue = '';
    }
}

$checks = [
    12 => ['NIK', ': 12345656556565'],
    13 => ['Nama', ': Justin'],
    14 => ['Tempat', '/', 'Tgl', ' Lahir', ': ', 'Tasikmalaya', ', 16-06-1945'],
    15 => ['Jenis Kelamin', ': Laki-', 'laki'],
    16 => ['Status ', 'perkawinan', ': Kawin'],
    17 => ['Pekerjaan', ': ', 'Buruh', ' Harian Lepas'],
    18 => ['Alamat ', ': ', 'Kp', ' ', 'kampungan', ' RT 100 RW 002 Desa ', 'Gunajaya'],
    19 => ['  ', 'Kecamatan', ' ', 'Manonjaya', ' ', 'Kabupaten', ' ', 'Tasikmalaya'],
    31 => ['Gunajaya', ', 5 November 2025'],
    38 => ['NAMA KEPALA DESA', ',SP.'],
];

foreach ($checks as $paragraphIndex => $expected) {
    $paragraph = $paragraphs->item($paragraphIndex);

    if (! $paragraph || getRunValues($xpath, $paragraph) !== $expected) {
        $zip->close();
        exit("Pemeriksaan gagal pada paragraf index $paragraphIndex. File tidak diubah.\n");
    }
}

// NIK dan nama
setRunValue($xpath, $paragraphs->item(12), 1, ': ${nik}');
setRunValue($xpath, $paragraphs->item(13), 1, ': ${nama}');

// Tempat dan tanggal lahir
setRunValue($xpath, $paragraphs->item(14), 5, '${tempat_lahir}');
setRunValue($xpath, $paragraphs->item(14), 6, ', ${tanggal_lahir}');

// Jenis kelamin
setRunValue($xpath, $paragraphs->item(15), 1, ': ${jenis_kelamin}');
setRunValue($xpath, $paragraphs->item(15), 2, '');

// Status perkawinan
setRunValue($xpath, $paragraphs->item(16), 2, ': ${status_perkawinan}');

// Pekerjaan
setRunValue($xpath, $paragraphs->item(17), 2, '${pekerjaan}');
setRunValue($xpath, $paragraphs->item(17), 3, '');

// Alamat baris pertama
setRunValue($xpath, $paragraphs->item(18), 2, '${alamat_baris_1}');

for ($i = 3; $i <= 6; $i++) {
    setRunValue($xpath, $paragraphs->item(18), $i, '');
}

// Alamat baris kedua, pertahankan indentasi awal
setRunValue($xpath, $paragraphs->item(19), 0, '  ${alamat_baris_2}');

for ($i = 1; $i <= 7; $i++) {
    setRunValue($xpath, $paragraphs->item(19), $i, '');
}

// Tanggal surat
setRunValue($xpath, $paragraphs->item(31), 1, ', ${tanggal_surat}');

// Nama Kepala Desa beserta gelar dari database
setRunValue($xpath, $paragraphs->item(38), 0, '${nama_pejabat}');
setRunValue($xpath, $paragraphs->item(38), 1, '');

if (! $zip->addFromString('word/document.xml', $dom->saveXML())) {
    $zip->close();
    exit("Gagal menulis XML.\n");
}

if (! $zip->close()) {
    exit("Gagal menyimpan DOCX.\n");
}

require 'vendor/autoload.php';

$template = new TemplateProcessor($file);

echo "BERHASIL. Placeholder terdeteksi:\n";
print_r($template->getVariables());

echo "\nCheckpoint: $backup\n";
