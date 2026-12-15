<?php

use PhpOffice\PhpWord\TemplateProcessor;

$file = 'storage/app/templates/surat/domisili/domisili_kepala_desa_working.docx';
$backup = 'storage/app/templates/surat/domisili/domisili_kepala_desa_before_identitas.docx';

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

function replaceRuns($xpath, $paragraph, $expected, $replacements, $label)
{
    $runs = $xpath->query('./w:r', $paragraph);
    $actual = getRunValues($xpath, $paragraph);

    if ($actual !== $expected) {
        throw new RuntimeException("Struktur tidak sesuai: $label");
    }

    foreach ($replacements as $index => $value) {
        $nodes = $xpath->query('.//w:t', $runs->item($index));

        if ($nodes->length !== 1) {
            throw new RuntimeException("Jumlah text node tidak sesuai: $label, run $index");
        }

        $nodes->item(0)->nodeValue = $value;
    }

    echo "OK: $label\n";
}

try {
    $paragraphs = $xpath->query('//w:p');

    replaceRuns($xpath, $paragraphs->item(12),
        ['NIK', ': 12345656556565'],
        [null, ': ${nik}'], 'NIK');

    replaceRuns($xpath, $paragraphs->item(13),
        ['Nama', ': Justin'],
        [null, ': ${nama}'], 'Nama');

    replaceRuns($xpath, $paragraphs->item(14),
        ['Tempat', '/', 'Tgl', ' Lahir', ': ', 'Tasikmalaya', ', 16-06-1945'],
        [null, null, null, null, null, '${tempat_lahir}', ', ${tanggal_lahir}'],
        'Tempat dan tanggal lahir');

    replaceRuns($xpath, $paragraphs->item(15),
        ['Jenis Kelamin', ': Laki-', 'laki'],
        [null, ': ${jenis_kelamin}', ''],
        'Jenis kelamin');

    replaceRuns($xpath, $paragraphs->item(16),
        ['Status ', 'perkawinan', ': Kawin'],
        [null, null, ': ${status_perkawinan}'],
        'Status perkawinan');

    replaceRuns($xpath, $paragraphs->item(17),
        ['Pekerjaan', ': ', 'Buruh', ' Harian Lepas'],
        [null, null, '${pekerjaan}', ''],
        'Pekerjaan');

    replaceRuns($xpath, $paragraphs->item(18),
        ['Alamat ', ': ', 'Kp', ' ', 'kampungan', ' RT 100 RW 002 Desa ', 'Gunajaya'],
        [null, null, '${alamat_baris_1}', '', '', '', ''],
        'Alamat baris pertama');

    replaceRuns($xpath, $paragraphs->item(19),
        ['  ', 'Kecamatan', ' ', 'Manonjaya', ' ', 'Kabupaten', ' ', 'Tasikmalaya'],
        ['${alamat_baris_2}', '', '', '', '', '', '', ''],
        'Alamat baris kedua');

    $xml = $dom->saveXML();

    if (! $zip->addFromString('word/document.xml', $xml)) {
        throw new RuntimeException('Gagal menulis XML.');
    }

    if (! $zip->close()) {
        throw new RuntimeException('Gagal menyimpan DOCX.');
    }

} catch (Throwable $e) {
    $zip->close();
    exit("\nGAGAL: ".$e->getMessage()."\n");
}

require 'vendor/autoload.php';

$template = new TemplateProcessor($file);

echo "\nPlaceholder terdeteksi:\n";
print_r($template->getVariables());

echo "\nCheckpoint: $backup\n";
