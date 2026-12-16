<?php

namespace App\Http\Controllers\Warga;

use App\Exports\WargaTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\WargaImport;
use App\Models\ActivityLog;
use App\Models\Desa;
use App\Models\Warga;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use SweetAlert2\Laravel\Swal;

/**
 * Menangani upload, pratinjau, dan penyimpanan massal data warga dari Excel.
 * Ringkasan baris gagal tetap dikirim melalui session karena dipakai sebagai
 * data tabel pada halaman hasil import, sedangkan notifikasi hasil memakai
 * SweetAlert.
 */
class WargaImportController extends Controller
{
    private array $columns = [
        'nama_lengkap',
        'no_kk',
        'nik',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat',
        'rt',
        'rw',
        'kedusunan',
        'shdk',
        'agama',
        'status_perkawinan',
        'pendidikan_terakhir',
        'pekerjaan',
        'nama_ibu',
        'nama_ayah',
    ];

    private array $headings = [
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

    public function create(): View
    {
        return view('pages.warga.import');
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        return Excel::download(
            new WargaTemplateExport,
            'Template_Import_Data_Warga.xlsx'
        );
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $request->validate([
            'file_excel' => [
                'required',
                'file',
                'mimes:xlsx,xls',
                'max:5120',
            ],
        ], [
            'file_excel.required' => 'Silakan pilih file Excel terlebih dahulu.',
            'file_excel.mimes' => 'File harus berformat XLSX atau XLS.',
            'file_excel.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $path = $request->file('file_excel')->store(
            'imports/'.$request->user()->getAuthIdentifier(),
            'local'
        );

        try {
            $sheets = Excel::toCollection(
                new WargaImport,
                $path,
                'local'
            );

            $rows = $sheets->first();

            if (! $rows || $rows->isEmpty()) {
                throw new \RuntimeException('File Excel tidak memiliki data.');
            }

            $actualHeadings = collect($rows->first())
                ->map(fn ($value) => strtoupper(trim((string) $value)))
                ->values()
                ->all();

            if ($actualHeadings !== $this->headings) {
                throw new \RuntimeException(
                    'Susunan kolom tidak sesuai template resmi. Silakan download template terbaru.'
                );
            }

            $previewRows = [];
            $seenNik = [];
            $rowNumber = 1;

            foreach ($rows->slice(1) as $row) {
                $rowNumber++;

                $values = array_values($row->toArray());

                if (collect($values)->every(
                    fn ($value) => $value === null || trim((string) $value) === ''
                )) {
                    continue;
                }

                $data = [];

                foreach ($this->columns as $index => $column) {
                    $value = $values[$index] ?? null;

                    if ($column === 'tanggal_lahir') {
                        $value = $this->normalizeDate($value);
                    } elseif (in_array($column, ['nik', 'no_kk'])) {
                        $value = preg_replace('/[\s-]+/', '', (string) $value);
                    } else {
                        $value = trim((string) ($value ?? ''));
                    }

                    $data[$column] = $value === '' ? null : $value;
                }

                $validator = Validator::make($data, [
                    'nama_lengkap' => [
                        'required',
                        'string',
                        'min:3',
                        'max:150',
                        "regex:/^[\pL\s\.\,\'\-]+$/u",
                    ],
                    'no_kk' => ['nullable', 'string', 'digits:16'],
                    'nik' => ['required', 'string', 'digits:16'],
                    'tempat_lahir' => ['nullable', 'string', 'max:100'],
                    'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
                    'jenis_kelamin' => ['nullable', 'string', 'max:20'],
                    'alamat' => ['nullable', 'string'],
                    'rt' => ['nullable', 'string', 'regex:/^\d{1,3}$/'],
                    'rw' => ['nullable', 'string', 'regex:/^\d{1,3}$/'],
                    'kedusunan' => ['nullable', 'string', 'max:100'],
                    'shdk' => ['nullable', 'string', 'max:50'],
                    'agama' => ['nullable', 'string', 'max:30'],
                    'status_perkawinan' => ['nullable', 'string', 'max:50'],
                    'pendidikan_terakhir' => ['nullable', 'string', 'max:100'],
                    'pekerjaan' => ['nullable', 'string', 'max:100'],
                    'nama_ibu' => ['nullable', 'string', 'max:150'],
                    'nama_ayah' => ['nullable', 'string', 'max:150'],
                ]);

                $errors = $validator->errors()->all();

                $nik = $data['nik'];

                if ($nik && Warga::where('nik', $nik)->exists()) {
                    $errors[] = 'NIK sudah terdaftar di database.';
                }

                if ($nik && isset($seenNik[$nik])) {
                    $errors[] = 'NIK duplikat pada baris '.$seenNik[$nik].' di file Excel.';
                } elseif ($nik) {
                    $seenNik[$nik] = $rowNumber;
                }

                $previewRows[] = [
                    'row' => $rowNumber,
                    'data' => $data,
                    'valid' => empty($errors),
                    'errors' => array_unique($errors),
                ];
            }

            if (empty($previewRows)) {
                throw new \RuntimeException('Tidak ditemukan data warga untuk diperiksa.');
            }

            session()->put('warga_import_path', $path);

            return view('pages.warga.preview', [
                'previewRows' => $previewRows,
                'validCount' => collect($previewRows)->where('valid', true)->count(),
                'invalidCount' => collect($previewRows)->where('valid', false)->count(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            session()->forget('warga_import_path');

            return redirect()
                ->route('warga.import')
                ->withErrors([
                    'file_excel' => $exception instanceof \RuntimeException
                        ? $exception->getMessage()
                        : 'File Excel gagal dibaca. Periksa kembali file yang diunggah.',
                ]);
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $userId = $request->user()->getAuthIdentifier();
        $path = session('warga_import_path');

        if (
            ! $path ||
            ! str_starts_with($path, 'imports/'.$userId.'/') ||
            ! Storage::disk('local')->exists($path)
        ) {
            session()->forget('warga_import_path');

            return redirect()
                ->route('warga.import')
                ->withErrors(['File import tidak ditemukan. Silakan upload ulang.']);
        }

        try {
            $sheets = Excel::toCollection(new WargaImport, $path, 'local');
            $rows = $sheets->first();

            if (! $rows || $rows->isEmpty()) {
                throw new \RuntimeException('File Excel tidak memiliki data.');
            }

            $actualHeadings = collect($rows->first())
                ->map(fn ($value) => strtoupper(trim((string) $value)))
                ->values()
                ->all();

            if ($actualHeadings !== $this->headings) {
                throw new \RuntimeException('Susunan kolom Excel tidak sesuai template.');
            }

            $desa = Desa::query()
                ->orderBy('id_desa')
                ->firstOrFail();

            $validRows = [];
            $failedRows = [];
            $seenNik = [];
            $rowNumber = 1;

            foreach ($rows->slice(1) as $row) {
                $rowNumber++;
                $values = array_values($row->toArray());

                if (collect($values)->every(
                    fn ($value) => $value === null || trim((string) $value) === ''
                )) {
                    continue;
                }

                $data = [];

                foreach ($this->columns as $index => $column) {
                    $value = $values[$index] ?? null;

                    if ($column === 'tanggal_lahir') {
                        $value = $this->normalizeDate($value);
                    } elseif (in_array($column, ['nik', 'no_kk'])) {
                        $value = preg_replace('/[\s-]+/', '', (string) $value);
                    } else {
                        $value = trim((string) ($value ?? ''));
                    }

                    $data[$column] = $value === '' ? null : $value;
                }

                $validator = Validator::make($data, [
                    'nama_lengkap' => [
                        'required',
                        'string',
                        'min:3',
                        'max:150',
                        "regex:/^[\pL\s\.\,\'\-]+$/u",
                    ],
                    'no_kk' => ['nullable', 'string', 'digits:16'],
                    'nik' => ['required', 'string', 'digits:16'],
                    'tempat_lahir' => ['nullable', 'string', 'max:100'],
                    'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
                    'jenis_kelamin' => ['nullable', 'string', 'max:20'],
                    'alamat' => ['nullable', 'string'],
                    'rt' => ['nullable', 'string', 'regex:/^\d{1,3}$/'],
                    'rw' => ['nullable', 'string', 'regex:/^\d{1,3}$/'],
                    'kedusunan' => ['nullable', 'string', 'max:100'],
                    'shdk' => ['nullable', 'string', 'max:50'],
                    'agama' => ['nullable', 'string', 'max:30'],
                    'status_perkawinan' => ['nullable', 'string', 'max:50'],
                    'pendidikan_terakhir' => ['nullable', 'string', 'max:100'],
                    'pekerjaan' => ['nullable', 'string', 'max:100'],
                    'nama_ibu' => ['nullable', 'string', 'max:150'],
                    'nama_ayah' => ['nullable', 'string', 'max:150'],
                ]);

                $errors = $validator->errors()->all();
                $nik = $data['nik'];

                if ($nik && isset($seenNik[$nik])) {
                    $errors[] = 'NIK duplikat pada file Excel.';
                } elseif ($nik) {
                    $seenNik[$nik] = true;
                }

                if ($nik && Warga::where('nik', $nik)->exists()) {
                    $errors[] = 'NIK sudah terdaftar di database.';
                }

                if (! empty($errors)) {
                    $failedRows[] = [
                        'row' => $rowNumber,
                        'nama_lengkap' => $data['nama_lengkap'] ?? '-',
                        'nik' => $nik ?: '-',
                        'errors' => $errors,
                    ];

                    continue;
                }

                $validRows[] = $data;
            }

            $savedCount = count($validRows);
            $invalidCount = count($failedRows);

            if ($savedCount > 0) {
                DB::transaction(function () use ($validRows, $desa, $userId) {
                    foreach ($validRows as $data) {
                        $warga = Warga::create([
                            ...$data,
                            'desa_id' => $desa->id_desa,
                            'create_by' => $userId,
                            'is_active' => true,
                        ]);

                        ActivityLog::create([
                            'user_id' => $userId,
                            'activity' => 'CREATE',
                            'module' => 'warga',
                            'description' => 'Import data warga: '.$warga->nama_lengkap,
                            'record_id' => $warga->getKey(),
                            'old_values' => null,
                            'new_values' => $warga->only([
                                'nama_lengkap',
                                'kedusunan',
                            ]),
                        ]);
                    }
                });
            }

            Storage::disk('local')->delete($path);
            session()->forget('warga_import_path');

            if ($savedCount === 0) {
                return redirect()
                    ->route('warga.import')
                    ->with('import_failed_rows', $failedRows)
                    ->with('import_summary', [
                        'saved' => 0,
                        'failed' => $invalidCount,
                    ])
                    ->withErrors([
                        'file_excel' => 'Tidak ada data valid yang dapat disimpan.',
                    ]);
            }

            $message = "Import selesai. {$savedCount} data berhasil disimpan dan {$invalidCount} data dilewati.";

            Swal::success([
                'title' => $message,
            ]);

            return redirect()
                ->route('warga.import')
                ->with('import_summary', [
                    'saved' => $savedCount,
                    'failed' => $invalidCount,
                ])
                ->with('import_failed_rows', $failedRows);

        } catch (\Throwable $exception) {
            report($exception);

            Storage::disk('local')->delete($path);
            session()->forget('warga_import_path');

            return redirect()
                ->route('warga.import')
                ->withErrors([
                    'file_excel' => $exception instanceof \RuntimeException
                        ? $exception->getMessage()
                        : 'Import gagal. Tidak ada data yang disimpan. Silakan periksa kembali file dan coba lagi.',
                ]);
        }
    }

    private function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return Date::excelToDateTimeObject($value)->format('Y-m-d');
            }

            $value = trim((string) $value);

            foreach (['d-m-Y', 'Y-m-d'] as $format) {
                $date = Carbon::createFromFormat('!'.$format, $value);

                if ($date && $date->format($format) === $value) {
                    return $date->format('Y-m-d');
                }
            }

            return $value;
        } catch (\Throwable) {
            return (string) $value;
        }
    }
}
