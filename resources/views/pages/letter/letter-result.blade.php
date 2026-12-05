@extends('layouts.app')

@section('content')
<div class="app-create-letter">
    <div class="mb-3">
        <h1 class="app-page-title fw-bold mb-1">Hasil Pembuatan Surat</h1>
        <p class="app-description mb-0">
            Informasi surat yang berhasil disimpan.
        </p>
    </div>

    <x-letter-stepper :current="5" />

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

    <div class="card app-card app-success-card">
        <div class="card-body d-flex flex-column align-items-center text-center">

            <div class="app-success-illustration" aria-hidden="true">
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

            <h2 class="app-success-title fw-bold mb-1">
                Surat Berhasil Disimpan!
            </h2>

            <p class="app-success-description mb-4">
                Data surat berhasil disimpan ke dalam sistem.
            </p>

            <div class="app-success-details d-flex align-items-center text-start w-100 mb-4">
                <i class="bi bi-info-circle app-success-details-icon"></i>

                <div class="app-success-detail-list">
                    <div>
                        <span>Nomor Surat</span>
                        <b>:</b>
                        <strong>{{ $surat->nomor_surat }}</strong>
                    </div>

                    <div>
                        <span>Nama Warga</span>
                        <b>:</b>
                        <strong>{{ $surat->warga->nama_lengkap }}</strong>
                    </div>

                    <div>
                        <span>Jenis Surat</span>
                        <b>:</b>
                        <strong>{{ $surat->jenisSurat->nama_jenis }}</strong>
                    </div>

                    <div>
                        <span>Tanggal Surat</span>
                        <b>:</b>
                        <strong>{{ $surat->tanggal_surat->format('d-m-Y') }}</strong>
                    </div>

                    <div>
                        <span>Status</span>
                        <b>:</b>
                        <strong>{{ ucfirst($surat->status) }}</strong>
                    </div>

                    <div>
                        <span>Dokumen PDF</span>
                        <b>:</b>
                        @if ($surat->file_hasil && $surat->file_hash)
                            <strong class="text-success">Tersedia</strong>
                        @else
                            <strong class="text-warning">Belum tersedia</strong>
                        @endif
                    </div>

                    @if ($surat->generated_at)
                        <div>
                            <span>Dibuat pada</span>
                            <b>:</b>
                            <strong>{{ $surat->generated_at->format('d-m-Y H:i') }}</strong>
                        </div>
                    @endif
                </div>
            </div>


            @if ($surat->file_hasil && $surat->file_hash)
                <a href="{{ route('surat.pdf', $surat->id_surat) }}"
                target="_blank"
                rel="noopener"
                class="btn btn-success app-success-action app-touch-target mb-3">
                    <i class="bi bi-file-earmark-pdf"></i>
                    <span>Lihat / Cetak PDF</span>
                    <i class="bi bi-arrow-up-right"></i>
                </a>
            @elseif ($surat->status !== 'dibatalkan')
                <form action="{{ route('surat.generate', $surat->id_surat) }}"
                    method="POST"
                    class="mb-3">
                    @csrf

                    <button type="submit"
                            class="btn btn-warning app-success-action app-touch-target">
                        <i class="bi bi-arrow-clockwise"></i>
                        <span>Buat Ulang PDF</span>
                    </button>
                </form>
            @endif


            @if (
                $surat->status !== 'dibatalkan' &&
                (auth()->user()->role === 'admin' ||
                (int) $surat->user_id === (int) auth()->id())
            )
                <div class="w-100 border rounded-3 p-3 mb-3 text-start">
                    <h5 class="fw-bold text-danger mb-2">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Batalkan Surat
                    </h5>

                    <p class="text-muted small mb-3">
                        Pembatalan bersifat permanen. Nomor surat yang sudah digunakan
                        tidak akan dipakai kembali.
                    </p>

                    <form action="{{ route('surat.cancel', $surat->id_surat) }}"
                        method="POST"
                        onsubmit="return confirm('Apakah Anda yakin ingin membatalkan surat ini? Pembatalan tidak dapat dibatalkan kembali.');">
                        @csrf

                        <div class="mb-3">
                            <label for="alasan" class="form-label fw-semibold">
                                Alasan Pembatalan <span class="text-danger">*</span>
                            </label>

                            <textarea
                                name="alasan"
                                id="alasan"
                                rows="3"
                                maxlength="1000"
                                required
                                class="form-control @error('alasan') is-invalid @enderror"
                                placeholder="Tuliskan alasan pembatalan surat...">{{ old('alasan') }}</textarea>

                            @error('alasan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-x-circle me-1"></i>
                            Batalkan Surat
                        </button>
                    </form>
                </div>
            @endif

            <a href="{{ route('create-letter-step-1-to-3') }}"
               class="btn btn-primary app-success-action app-touch-target">
                <i class="bi bi-file-earmark-plus"></i>
                <span>Buat Surat Lagi</span>
                <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</div>
@endsection
