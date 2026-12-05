@extends('layouts.app')

@section('content')
<div class="app-create-letter">
    <div class="mb-3">
        <h1 class="app-page-title fw-bold mb-1">Konfirmasi Surat</h1>
        <p class="app-description mb-0">
            Periksa kembali data surat sebelum disimpan.
        </p>
    </div>

    <x-letter-stepper :current="5" />

    <div class="card app-card">
        <div class="card-body">
            <h5 class="fw-bold mb-3">Ringkasan Surat</h5>

            <div class="table-responsive">
                <table class="table align-middle">
                    <tbody>
                        <tr>
                            <th width="35%">Kategori Surat</th>
                            <td>{{ $kategoriSurat->nama_kategori }}</td>
                        </tr>
                        <tr>
                            <th>Jenis Surat</th>
                            <td>{{ $jenisSurat->nama_jenis }}</td>
                        </tr>
                        <tr>
                            <th>Nama Warga</th>
                            <td>{{ $warga->nama_lengkap }}</td>
                        </tr>
                        <tr>
                            <th>NIK</th>
                            <td>{{ $warga->nik }}</td>
                        </tr>
                        <tr>
                            <th>Pejabat Penandatangan</th>
                            <td>
                                {{ $pejabat->jabatan }} - {{ $pejabat->nama_pejabat }}
                            </td>
                        </tr>
                        <tr>
                            <th>Tanggal Surat</th>
                            <td>
                                {{ \Carbon\Carbon::parse($details['tanggal_surat'])->format('d-m-Y') }}
                            </td>
                        </tr>
                        <tr>
                            <th>Keperluan</th>
                            <td>{{ $details['keperluan'] ?: '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="alert alert-info mt-3">
                <i class="bi bi-info-circle me-1"></i>
                Nomor surat akan dibuat otomatis ketika data dikonfirmasi dan disimpan.
            </div>

            <div class="d-flex justify-content-between flex-wrap gap-2 mt-4">
                <a href="{{ route('create-letter-step-4') }}"
                   class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali
                </a>

                <form action="{{ route('surat.store') }}" method="POST">
                    @csrf

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>
                        Simpan & Buat Surat
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
