@extends('layouts.app')

@section('content')
<div class="app-warga-page">
    <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3 mb-4">
        <div>
            <h1 class="app-page-title fw-bold mb-2">Import Data Warga</h1>
            <p class="app-warga-description mb-0">
                Tambahkan banyak data warga sekaligus menggunakan file Excel.
            </p>
        </div>

        <a href="{{ route('warga.index') }}"
           class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center gap-2">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali</span>
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">Terjadi kesalahan:</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('import_summary'))
        @php
            $summary = session('import_summary');
            $failedRows = session('import_failed_rows', []);
        @endphp

        <div class="card app-card mb-4">
            <div class="card-body p-3 p-md-4">
                <h5 class="fw-bold mb-3">
                    <i class="bi bi-clipboard-check text-primary me-2"></i>
                    Ringkasan Hasil Import
                </h5>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="rounded-3 bg-success-subtle p-3">
                            <div class="text-success small fw-semibold">Berhasil Disimpan</div>
                            <div class="fs-3 fw-bold text-success">
                                {{ $summary['saved'] }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="rounded-3 bg-danger-subtle p-3">
                            <div class="text-danger small fw-semibold">Gagal / Dilewati</div>
                            <div class="fs-3 fw-bold text-danger">
                                {{ $summary['failed'] }}
                            </div>
                        </div>
                    </div>
                </div>

                @if (count($failedRows) > 0)
                    <h6 class="fw-bold mb-3">Detail Data yang Gagal Diimpor</h6>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center">Baris Excel</th>
                                    <th>Nama Lengkap</th>
                                    <th>NIK</th>
                                    <th>Alasan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($failedRows as $failed)
                                    <tr>
                                        <td class="text-center">
                                            {{ $failed['row'] }}
                                        </td>
                                        <td>
                                            {{ $failed['nama_lengkap'] }}
                                        </td>
                                        <td>
                                            {{ $failed['nik'] }}
                                        </td>
                                        <td>
                                            <ul class="mb-0 ps-3">
                                                @foreach ($failed['errors'] as $reason)
                                                    <li class="text-danger">{{ $reason }}</li>
                                                @endforeach
                                            </ul>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-success mb-0">
                        <i class="bi bi-check-circle me-1"></i>
                        Semua data berhasil disimpan. Tidak ada data yang gagal.
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="card app-card mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex align-items-start gap-3">
                <div class="rounded-3 bg-success-subtle text-success p-3">
                    <i class="bi bi-file-earmark-excel fs-3"></i>
                </div>

                <div class="flex-grow-1">
                    <h5 class="fw-bold mb-1">1. Download Template Excel</h5>
                    <p class="text-secondary mb-3">
                        Gunakan template resmi agar susunan kolom sesuai dengan sistem.
                    </p>

                    <a href="{{ route('warga.template') }}"
                       class="btn btn-success d-inline-flex align-items-center gap-2">
                        <i class="bi bi-download"></i>
                        Download Template
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="card app-card mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex align-items-start gap-3 mb-3">
                <div class="rounded-3 bg-primary-subtle text-primary p-3">
                    <i class="bi bi-cloud-arrow-up fs-3"></i>
                </div>

                <div>
                    <h5 class="fw-bold mb-1">2. Upload File Excel</h5>
                    <p class="text-secondary mb-0">
                        Pilih file Excel yang sudah diisi sesuai template.
                    </p>
                </div>
            </div>

            <form action="{{ route('warga.import.preview') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label for="file_excel" class="form-label fw-semibold">
                        File Excel
                    </label>

                    <input
                        type="file"
                        class="form-control"
                        id="file_excel"
                        name="file_excel"
                        accept=".xlsx,.xls"
                        required
                    >

                    <div class="form-text">
                        Format yang diperbolehkan: XLSX atau XLS. Maksimal 5 MB.
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search me-1"></i>
                    Periksa dan Preview Data
                </button>

                <div class="form-text mt-2">
                    Data akan diperiksa terlebih dahulu sebelum disimpan ke database.
                </div>
            </form>
        </div>
    </div>

    <div class="card app-card">
        <div class="card-body p-3 p-md-4">
            <h5 class="fw-bold mb-3">
                <i class="bi bi-info-circle text-primary me-2"></i>
                Petunjuk Pengisian
            </h5>

            <ul class="mb-0 ps-3">
                <li class="mb-2">Gunakan template Excel yang disediakan sistem.</li>
                <li class="mb-2">
                    Isi NIK, Nomor KK, RT, dan RW sebagai teks. Jika Excel mengubah angka menjadi notasi ilmiah atau menghilangkan angka nol di depan, awali nilai dengan tanda petik satu, contohnya '3200000000000001 atau '001. Tanda petik tidak akan ikut tersimpan ke database.
                </li>
                <li class="mb-2">Nama Lengkap dan NIK wajib diisi.</li>
                <li class="mb-2">NIK dan Nomor KK harus terdiri dari 16 digit.</li>
                <li class="mb-2">Tanggal lahir menggunakan format DD-MM-YYYY.</li>
                <li class="mb-2">RT dan RW boleh dikosongkan atau diisi 1–3 digit.</li>
                <li class="mb-2">Data NIK yang sudah terdaftar tidak dapat diimport kembali.</li>
                <li>Pastikan data sudah benar sebelum melanjutkan proses import.</li>
            </ul>
        </div>
    </div>
</div>
@endsection
