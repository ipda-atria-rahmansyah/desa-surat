@extends('layouts.app')

@section('content')
    <div class="app-create-letter">
        <div class="mb-3">
            <h1 class="app-page-title fw-bold mb-1">Buat Surat</h1>
            <p class="app-description mb-0">
                Periksa data warga dan lengkapi informasi surat.
            </p>
        </div>

        <x-letter-stepper :current="4" />

        <div class="row g-3">
            {{-- Kolom Kiri: Data Warga --}}
            <div class="col-12 col-lg-6">
                <div class="card app-card h-100">
                    <div class="card-body d-flex flex-column gap-3">
                        <h2 class="app-card-title fw-semibold mb-0">
                            <i class="bi bi-check-lg text-success me-1"></i>
                            Data Warga
                        </h2>

                        <div class="d-flex flex-column flex-sm-row align-items-center align-items-sm-start gap-3">
                            <span
                                class="app-resident-avatar rounded-circle d-flex align-items-center justify-content-center flex-shrink-0">
                                <i class="bi bi-person-fill"></i>
                            </span>

                            <div class="app-resident-details flex-grow-1 w-100">
                                <div class="app-data-row">
                                    <span class="app-field-label fs-">Nama</span>
                                    <span>{{ $warga->nama_lengkap }}</span>
                                </div>

                                <div class="app-data-row">
                                    <span class="app-field-label">NIK</span>
                                    <span>{{ $warga->nik }}</span>
                                </div>

                                <div class="app-data-row">
                                    <span class="app-field-label">Tempat/Tgl Lahir</span>
                                    <span>
                                        {{ $warga->tempat_lahir ?: '-' }},
                                        {{ $warga->tanggal_lahir?->format('d-m-Y') ?? '-' }}
                                    </span>
                                </div>

                                <div class="app-data-row">
                                    <span class="app-field-label">Jenis Kelamin</span>
                                    <span>{{ $warga->jenis_kelamin ?: '-' }}</span>
                                </div>

                                <div class="app-data-row">
                                    <span class="app-field-label">Agama</span>
                                    <span>{{ $warga->agama ?: '-' }}</span>
                                </div>

                                <div class="app-data-row">
                                    <span class="app-field-label">Pekerjaan</span>
                                    <span>{{ $warga->pekerjaan ?: '-' }}</span>
                                </div>

                                <div class="app-data-row mb-0">
                                    <span class="app-field-label">Alamat</span>
                                    <span>
                                        {{ $warga->alamat ?: '-' }}<br>
                                        RT {{ $warga->rt ?: '-' }}/RW {{ $warga->rw ?: '-' }}<br>
                                        {{ $warga->kedusunan ?: '-' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Grup Tombol Aksi di Bagian Bawah Kartu --}}
                        <div class="d-flex flex-column gap-2 mt-auto pt-2">
                            {{-- <button type="button" class="btn btn-primary app-touch-target w-100" data-bs-toggle="modal"
                                data-bs-target="#editWargaModal">
                                <i class="bi bi-pencil-square me-1"></i>
                                Ubah Data Warga
                            </button> --}}

                            <a href="{{ route('create-letter-step-1-to-3') }}"
                                class="btn btn-outline-primary app-touch-target w-100">
                                <i class="bi bi-arrow-left me-1"></i>
                                Ubah Pilihan Warga
                            </a>
                        </div>
                    </div>
                </div>
            </div> {{-- Penutup col-lg-6 kiri yang sebelumnya hilang --}}

            {{-- Kolom Kanan: Data Surat --}}
            <div class="col-12 col-lg-6">
                <div class="card app-card h-100">
                    <div class="card-body d-flex flex-column gap-3">
                        <h2 class="app-card-title fw-semibold mb-0">Data Surat</h2>

                        <form action="{{ route('create-letter-step-5.store') }}" method="POST"
                            class="d-flex flex-column gap-3 flex-grow-1">
                            @csrf

                            <div>
                                <label class="form-label app-field-label">Kategori Surat</label>
                                <input type="text" class="form-control app-touch-target"
                                    value="{{ $kategoriSurat->nama_kategori }}" disabled>
                            </div>

                            <div>
                                <label class="form-label app-field-label">Jenis Surat</label>
                                <input type="text" class="form-control app-touch-target"
                                    value="{{ $jenisSurat->nama_jenis }}" disabled>
                            </div>

                            <div>
                                <label for="pejabat-id" class="form-label app-field-label">
                                    Pejabat Penandatangan
                                </label>

                                <select id="pejabat-id" name="pejabat_id"
                                    class="form-select app-touch-target @error('pejabat_id') is-invalid @enderror" required>
                                    <option value="">Pilih pejabat penandatangan</option>

                                    @foreach ($pejabat as $item)
                                        <option value="{{ $item->id_pejabat }}"
                                            {{ old('pejabat_id') == $item->id_pejabat ? 'selected' : '' }}>
                                            {{ $item->nama_pejabat }} - {{ $item->jabatan }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('pejabat_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror

                                @if ($pejabat->isEmpty())
                                    <small class="text-danger d-block mt-1">
                                        Belum ada data pejabat desa yang aktif.
                                    </small>
                                @endif
                            </div>

                            <div>
                                <label class="form-label app-field-label">Nomor Surat</label>
                                <input type="text" class="form-control app-touch-target"
                                    value="Dibuat otomatis saat surat disimpan" disabled>
                            </div>

                            <div>
                                <label for="letter-date" class="form-label app-field-label">
                                    Tanggal Surat
                                </label>

                                <div class="input-group">
                                    <span class="input-group-text app-input-icon">
                                        <i class="bi bi-calendar3"></i>
                                    </span>

                                    <input type="date" id="letter-date" name="tanggal_surat"
                                        class="form-control app-touch-target @error('tanggal_surat') is-invalid @enderror"
                                        value="{{ old('tanggal_surat', now()->toDateString()) }}" required>
                                </div>

                                @error('tanggal_surat')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>

                            <div>
                                <label for="letter-purpose" class="form-label app-field-label">
                                    Keperluan
                                </label>

                                <textarea id="letter-purpose" name="keperluan" class="form-control @error('keperluan') is-invalid @enderror"
                                    rows="3" maxlength="2000" placeholder="Masukkan keperluan pembuatan surat...">{{ old('keperluan') }}</textarea>

                                @error('keperluan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mt-auto pt-2">
                                <button type="submit" class="btn btn-primary app-touch-target w-100"
                                    {{ $pejabat->isEmpty() ? 'disabled' : '' }}>
                                    Simpan &amp; Lanjutkan
                                    <i class="bi bi-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Alert Informasi Bawah --}}
            <div class="col-12">
                <x-info-alert>
                    Data warga dan jenis surat diambil dari database.
                    Pastikan informasi sudah benar sebelum melanjutkan.
                </x-info-alert>
            </div>
        </div>
    </div>
@endsection
