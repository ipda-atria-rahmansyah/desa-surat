<?php

require 'vendor/autoload.php';

$folder = 'storage/app/templates/surat/domisili/';

$tests = [
    [
        'nama' => 'AN KEPALA DESA',
        'file' => $folder . 'domisili_atas_nama_kepala_desa_working.docx',
        'output' => $folder . 'uji_domisili_an.docx',
        'expected' => [
            'nomor_surat', 'nik', 'nama', 'tempat_lahir',
            'tanggal_lahir', 'jenis_kelamin', 'status_perkawinan',
            'pekerjaan', 'alamat_baris_1', 'alamat_baris_2',
            'tanggal_surat', 'jabatan', 'nama_pejabat', 'nip',
        ],
        'values' => [
            'nomor_surat' => '001/Ds.Gnj/I/2026',
            'nik' => '3206123456789001',
            'nama' => 'Ahmad Fauzi',
            'tempat_lahir' => 'Tasikmalaya',
            'tanggal_lahir' => '15-08-1995',
            'jenis_kelamin' => 'Laki-laki',
            'status_perkawinan' => 'Kawin',
            'pekerjaan' => 'Wiraswasta',
            'alamat_baris_1' => 'Kp. Sukamaju RT 001 RW 002 Desa Gunajaya',
            'alamat_baris_2' => 'Kecamatan Manonjaya Kabupaten Tasikmalaya',
            'tanggal_surat' => '1 Desember 2026',
            'jabatan' => 'Sekretaris Desa',
            'nama_pejabat' => 'Andi Saputra',
            'nip' => '198001012005011001',
        ],
    ],
    [
        'nama' => 'KEPALA DESA',
        'file' => $folder . 'domisili_kepala_desa_working.docx',
        'output' => $folder . 'uji_domisili_kades.docx',
        'expected' => [
            'nomor_surat', 'nik', 'nama', 'tempat_lahir',
            'tanggal_lahir', 'jenis_kelamin', 'status_perkawinan',
            'pekerjaan', 'alamat_baris_1', 'alamat_baris_2',
            'tanggal_surat', 'nama_pejabat',
        ],
        'values' => [
            'nomor_surat' => '002/Ds.Gnj/I/2026',
            'nik' => '3206123456789001',
            'nama' => 'Ahmad Fauzi',
            'tempat_lahir' => 'Tasikmalaya',
            'tanggal_lahir' => '15-08-1995',
            'jenis_kelamin' => 'Laki-laki',
            'status_perkawinan' => 'Kawin',
            'pekerjaan' => 'Wiraswasta',
            'alamat_baris_1' => 'Kp. Sukamaju RT 001 RW 002 Desa Gunajaya',
            'alamat_baris_2' => 'Kecamatan Manonjaya Kabupaten Tasikmalaya',
            'tanggal_surat' => '1 Desember 2026',
            'nama_pejabat' => 'Budi Santoso, S.P.',
        ],
    ],
];

foreach ($tests as $test) {
    echo "\n========== {$test['nama']} ==========\n";

    if (!file_exists($test['file'])) {
        echo "GAGAL: File template tidak ditemukan.\n";
        continue;
    }

    $template = new \PhpOffice\PhpWord\TemplateProcessor($test['file']);

    $actual = $template->getVariables();
    $expected = $test['expected'];

    sort($actual);
    sort($expected);

    if ($actual !== $expected) {
        echo "GAGAL: Daftar placeholder tidak sesuai.\n";
        print_r($actual);
        continue;
    }

    foreach ($test['values'] as $key => $value) {
        $template->setValue($key, $value);
    }

    $template->saveAs($test['output']);

    if (!file_exists($test['output'])) {
        echo "GAGAL: Dokumen hasil uji tidak terbentuk.\n";
        continue;
    }

    $check = new \PhpOffice\PhpWord\TemplateProcessor($test['output']);
    $remaining = $check->getVariables();

    $zip = new ZipArchive();
    $validZip = $zip->open($test['output'], ZipArchive::CHECKCONS) === true;

    if ($validZip) {
        $zip->close();
    }

    echo "Placeholder awal: " . count($actual) . "\n";
    echo "Placeholder tersisa: " . count($remaining) . "\n";
    echo "Ukuran file: " . filesize($test['output']) . " bytes\n";
    echo "Validasi ZIP: " . ($validZip ? 'OK' : 'GAGAL') . "\n";

    if (empty($remaining) && $validZip) {
        echo "HASIL: LULUS\n";
        echo "File: {$test['output']}\n";
    } else {
        echo "HASIL: PERLU PEMERIKSAAN\n";
        print_r($remaining);
    }
}

