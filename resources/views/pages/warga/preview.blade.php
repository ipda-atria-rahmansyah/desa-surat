@extends('layouts.app')

@section('content')
<div class="app-warga-page">
    <div class="mb-4">
        <h1 class="app-page-title fw-bold mb-2">Preview Import Data Warga</h1>
        <p class="app-warga-description mb-0">
            Periksa hasil validasi data sebelum menyimpannya ke database.
        </p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card app-card h-100">
                <div class="card-body">
                    <div class="text-secondary mb-1">Data Valid</div>
                    <div class="fs-3 fw-bold text-success">
                        {{ $validCount }}
                    </div>
                    <small class="text-secondary">Siap untuk disimpan</small>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card app-card h-100">
                <div class="card-body">
                    <div class="text-secondary mb-1">Data Tidak Valid</div>
                    <div class="fs-3 fw-bold text-danger">
                        {{ $invalidCount }}
                    </div>
                    <small class="text-secondary">Perlu diperbaiki</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card app-card mb-4">
        <div class="card-body p-3 p-md-4">
            <h5 class="fw-bold mb-2">Hasil Pemeriksaan</h5>
            <p class="text-secondary mb-3">
                Periksa data dan alasan kesalahan pada setiap baris.
                Data tidak valid tidak akan disimpan.
            </p>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Baris</th>
                            <th>NIK</th>
                            <th>Nama Lengkap</th>
                            <th>No. KK</th>
                            <th>RT</th>
                            <th>RW</th>
                            <th>Status</th>
                            <th>Hasil Validasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($previewRows as $item)
                            <tr>
                                <td>{{ $item['row'] }}</td>
                                <td>{{ $item['data']['nik'] ?? '-' }}</td>
                                <td>{{ $item['data']['nama_lengkap'] ?? '-' }}</td>
                                <td>{{ $item['data']['no_kk'] ?? '-' }}</td>
                                <td>{{ $item['data']['rt'] ?? '-' }}</td>
                                <td>{{ $item['data']['rw'] ?? '-' }}</td>
                                <td>
                                    @if ($item['valid'])
                                        <span class="badge text-bg-success">Valid</span>
                                    @else
                                        <span class="badge text-bg-danger">Tidak Valid</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($item['valid'])
                                        <span class="text-success">Data memenuhi validasi.</span>
                                    @else
                                        <ul class="text-danger mb-0 ps-3">
                                            @foreach ($item['errors'] as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
        <a href="{{ route('warga.import') }}"
        class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>

        @if ($validCount > 0)
            <form action="{{ route('warga.import.store') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-success"
                        onclick="return confirm('Simpan {{ $validCount }} data warga yang valid ke database?')">
                    <i class="bi bi-database-check me-1"></i>
                    Simpan Data Valid ({{ $validCount }})
                </button>
            </form>
        @else
            <button type="button" class="btn btn-secondary" disabled>
                <i class="bi bi-database-check me-1"></i>
                Tidak Ada Data Valid
            </button>
        @endif
    </div>
</div>
@endsection
