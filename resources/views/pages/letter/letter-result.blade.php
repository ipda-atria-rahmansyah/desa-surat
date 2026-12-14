@extends('layouts.app')

@section('content')
<div class="app-create-letter">
    {{-- Header Halaman --}}
    <div class="mb-3">
        <h1 class="app-page-title fw-bold mb-1">Buat Surat</h1>
        <p class="app-description mb-0">
            Silahkan pilih kategori dan jenis surat, kemudian cari data warga berdasarkan NIK
        </p>
    </div>

    {{-- Stepper --}}
    <x-letter-stepper :current="5" />

    {{-- Alert Notifikasi --}}
    @if (session('success'))
        <div class="alert alert-success" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>
            {{ session('warning') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>
            {{ session('error') }}
        </div>
    @endif

    {{-- Konten Utama (Tanpa Card Putih Besar agar Menyatu seperti Desain) --}}
    <div class="d-flex flex-column align-items-center text-center pt-3 pb-5">

        {{-- Ilustrasi Sukses --}}
        <div class="app-success-illustration mb-2" aria-hidden="true">
            <span class="app-success-blob app-success-blob--one"></span>
            <span class="app-success-blob app-success-blob--two"></span>
            <span class="app-success-paper">
                <i class="bi bi-file-earmark-text"></i>
                <b><i class="bi bi-check-lg"></i></b>
            </span>
            <span class="app-success-rays app-success-rays--one"></span>
            <span class="app-success-rays app-success-rays--two"></span>
            <span class="app-success-rays app-success-rays--three"></span>
        </div>

        <h2 class="app-success-title fw-bold mb-1" style="color: #198754;">
            Surat Berhasil Disimpan!
        </h2>

        <p class="app-success-description text-muted small mb-4">
            Data Surat berhasil disimpan ke dalam sistem
        </p>

        {{-- Wrapper Lebar Terkontrol agar Kotak Hijau, Tombol, dan Kotak Merah Sejajar --}}
        <div class="w-100" style="max-width: 680px;">

            {{-- Kotak Ringkasan Detail Surat --}}
            <div class="rounded-3 p-4 mb-4 text-start d-flex align-items-center gap-3 gap-md-4"
                 style="background-color: #d7eadc; border: 1px solid #c3dfc9;">
                <div class="flex-shrink-0 ps-md-2">
                    <i class="bi bi-info-circle fs-3" style="color: #2e7d32;"></i>
                </div>

                <div class="app-success-detail-list w-100" style="font-size: 0.925rem; color: #1e293b;">
                    <div class="d-flex mb-1">
                        <span style="min-width: 125px;">Nomor Surat</span>
                        <span class="me-2">:</span>
                        <span>{{ $surat->nomor_surat }}</span>
                    </div>

                    <div class="d-flex mb-1">
                        <span style="min-width: 125px;">Nama Warga</span>
                        <span class="me-2">:</span>
                        <span>{{ $surat->warga->nama_lengkap }}</span>
                    </div>

                    <div class="d-flex mb-1">
                        <span style="min-width: 125px;">Jenis Surat</span>
                        <span class="me-2">:</span>
                        <span>{{ $surat->jenisSurat->nama_jenis }}</span>
                    </div>

                    <div class="d-flex mb-1">
                        <span style="min-width: 125px;">Tanggal Surat</span>
                        <span class="me-2">:</span>
                        <span>{{ $surat->tanggal_surat->format('d-m-Y') }}</span>
                    </div>

                    <div class="d-flex mb-1">
                        <span style="min-width: 125px;">Status</span>
                        <span class="me-2">:</span>
                        <span>{{ ucfirst($surat->status) }}</span>
                    </div>

                    <div class="d-flex mb-1">
                        <span style="min-width: 125px;">Dokumen PDF</span>
                        <span class="me-2">:</span>
                        @if ($surat->file_hasil && $surat->file_hash)
                            <span class="fw-medium" style="color: #2e7d32;">Tersedia</span>
                        @else
                            <span class="text-warning fw-medium">Belum tersedia</span>
                        @endif
                    </div>

                    @if ($surat->generated_at)
                        <div class="d-flex">
                            <span style="min-width: 125px;">Dibuat pada</span>
                            <span class="me-2">:</span>
                            <span>{{ $surat->generated_at->format('d-m-Y H:i') }}</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Tombol Aksi Utama Bersebelahan --}}
            <div class="d-flex flex-column flex-sm-row justify-content-center gap-3 mb-4">
                @if ($surat->file_hasil && $surat->file_hash)
                    <a href="{{ route('surat.pdf', $surat->id_surat) }}"
                       target="_blank"
                       rel="noopener"
                       class="btn d-inline-flex align-items-center justify-content-center gap-2 text-white fw-medium px-4 py-2 rounded-2 flex-fill"
                       style="background-color: #388e3c; border-color: #388e3c; max-width: 240px;">
                        <i class="bi bi-file-earmark-pdf-fill"></i>
                        <span>Lihat / Cetak PDF</span>
                    </a>
                @elseif ($surat->status !== 'dibatalkan')
                    <form action="{{ route('surat.generate', $surat->id_surat) }}"
                          method="POST"
                          class="flex-fill"
                          style="max-width: 240px;">
                        @csrf
                        <button type="submit"
                                class="btn btn-warning d-inline-flex align-items-center justify-content-center gap-2 fw-medium px-4 py-2 rounded-2 w-100">
                            <i class="bi bi-arrow-clockwise"></i>
                            <span>Buat Ulang PDF</span>
                        </button>
                    </form>
                @endif

                <a href="{{ route('create-letter-step-1-to-3') }}"
                   class="btn d-inline-flex align-items-center justify-content-center gap-2 text-white fw-medium px-4 py-2 rounded-2 flex-fill"
                   style="background-color: #1976d2; border-color: #1976d2; max-width: 240px;">
                    <i class="bi bi-file-earmark-plus-fill"></i>
                    <span>Buat Surat Lagi</span>
                </a>
            </div>

            {{-- Kotak Batalkan Surat --}}
            @if (
                $surat->status !== 'dibatalkan' &&
                (auth()->user()->role === 'admin' ||
                (int) $surat->user_id === (int) auth()->id())
            )
                <div class="rounded-3 p-4 text-start"
                     style="background-color: #fce8e6; border: 1px solid #f5c2c7;">
                    <h6 class="fw-bold mb-1 d-flex align-items-center gap-2" style="color: #c62828;">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span>Batalkan Surat</span>
                    </h6>

                    <p class="text-muted small mb-3">
                        Pembatalan bersifat permanen. Nomor surat yang sudah digunakan tidak akan dipakai kembali.
                    </p>

                    <form action="{{ route('surat.cancel', $surat->id_surat) }}"
                          method="POST"
                          onsubmit="return confirm('Apakah Anda yakin ingin membatalkan surat ini? Pembatalan tidak dapat dibatalkan kembali.');">
                        @csrf

                        <div class="mb-3">
                            <label for="alasan" class="form-label fw-semibold small text-dark">
                                Alasan Pembatalan <span class="text-danger">*</span>
                            </label>

                            <textarea
                                name="alasan"
                                id="alasan"
                                rows="4"
                                maxlength="1000"
                                required
                                class="form-control bg-white @error('alasan') is-invalid @enderror"
                                style="font-size: 0.9rem; resize: none;"
                                placeholder="Tulis alasan pembatalan surat">{{ old('alasan') }}</textarea>

                            @error('alasan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit"
                                    class="btn d-inline-flex align-items-center gap-2 text-white fw-medium px-3 py-2 rounded-2"
                                    style="background-color: #c62828; border-color: #c62828; font-size: 0.9rem;">
                                <i class="bi bi-x-circle-fill"></i>
                                <span>Batalkan Surat</span>
                            </button>
                        </div>
                    </form>
                </div>
            @endif

        </div>
    </div>
</div>
@endsection
