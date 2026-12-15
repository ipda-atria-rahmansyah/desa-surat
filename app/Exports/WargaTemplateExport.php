<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class WargaTemplateExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles
{
    public function headings(): array
    {
        return [
            'NAMA LENGKAP',
            'NO. KK',
            'NIK',
            'TEMPAT LAHIR',
            'TANGGAL LAHIR',
            'JENIS KELAMIN',
            'ALAMAT',
            'RT',
            'RW',
            'KEDUSUNAN',
            'SHDK',
            'AGAMA',
            'STATUS PERKAWINAN',
            'PENDIDIKAN TERAKHIR',
            'PEKERJAAN',
            'NAMA IBU',
            'NAMA AYAH',
        ];
    }

    public function array(): array
    {
        return [];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
            'E' => 'dd-mm-yyyy',
            'H' => NumberFormat::FORMAT_TEXT,
            'I' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('A1:Q1')->getFont()->setBold(true);

        $sheet->getStyle('A1:Q1')->getAlignment()
            ->setHorizontal('center')
            ->setVertical('center')
            ->setWrapText(true);

        $sheet->getRowDimension(1)->setRowHeight(30);

        $sheet->getComment('E1')
            ->getText()
            ->createTextRun('WAJIB DIISI. Format tanggal: dd-mm-yyyy. Tidak boleh melebihi hari ini.');

        return [];
    }
}
