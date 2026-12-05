<?php

namespace App\Exports;

use App\Models\Warga;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class WargaExport implements FromQuery, WithHeadings, WithMapping, WithColumnFormatting, WithStyles, ShouldAutoSize
{
    public function __construct(
        private readonly ?string $term = null,
        private readonly ?string $status = null,
    ) {}

    public function query(): Builder
    {
        $query = Warga::query()->orderBy('id_warga');

        if ($this->status !== null && $this->status !== '') {
            $query->where('is_active', $this->status === 'aktif');
        }

        if ($this->term !== null && $this->term !== '') {
            $escaped = addcslashes($this->term, '%_\\');

            if (ctype_digit($this->term)) {
                $query->where('nik', 'like', "%{$escaped}%");
            } else {
                $query->where(function ($query) use ($escaped) {
                    $query->where('nama_lengkap', 'like', "%{$escaped}%")
                        ->orWhere('alamat', 'like', "%{$escaped}%");
                });
            }
        }

        return $query;
    }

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

    public function map($warga): array
    {
        return [
            $warga->nama_lengkap,
            $warga->no_kk,
            $warga->nik,
            $warga->tempat_lahir,
            $warga->tanggal_lahir
                ? ExcelDate::dateTimeToExcel($warga->tanggal_lahir)
                : null,
            $warga->jenis_kelamin,
            $warga->alamat,
            $warga->rt,
            $warga->rw,
            $warga->kedusunan,
            $warga->shdk,
            $warga->agama,
            $warga->status_perkawinan,
            $warga->pendidikan_terakhir,
            $warga->pekerjaan,
            $warga->nama_ibu,
            $warga->nama_ayah,
        ];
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

        return [];
    }
}
