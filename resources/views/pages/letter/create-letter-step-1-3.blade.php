@extends('layouts.app')

@section('content')
{{--
    Halaman Buat Surat langkah 1–3.
    State kategori, jenis surat, pencarian warga, dan stepper dikelola oleh
    resources/js/letter-create.js; endpoint dan nama payload tetap dari backend.
--}}
<div class="app-create-letter"
     data-letter-create
     data-lookup-url="{{ route('surat.warga.lookup') }}"
     data-jenis-url="{{ route('surat.jenis-by-kategori', ['kategoriSurat' => '__ID__']) }}">
    <div class="mb-3">
        <h1 class="app-page-title fw-bold mb-1">Buat Surat</h1>
        <p class="app-description mb-0">Silakan pilih kategori dan jenis surat, kemudian cari data warga berdasarkan NIK.</p>
    </div>

    <x-letter-stepper :current="0" />

    <div class="row g-3">
        <div class="col-12 col-lg-5">
            <div class="card app-card h-100">
                <div class="card-body d-flex flex-column gap-3">
                    <h2 class="app-card-title fw-semibold mb-0">1. Pilih Kategori Surat</h2>
                    <div class="app-category-list d-flex flex-column gap-2">
                        @foreach ($kategoriSurat as $category)
                            <button
                                type="button"
                                class="app-category-option d-flex align-items-center gap-3 text-start"
                                data-category-id="{{ $category->id_kategori_surat }}"
                                aria-pressed="false"
                            >
                                <span class="app-category-icon d-flex align-items-center justify-content-center">
                                    <i class="bi bi-file-earmark-text"></i>
                                </span>
                                <span>
                                    <strong class="d-block">{{ $category->nama_kategori }}</strong>
                                    <small>{{ $category->deskripsi ?: 'Kategori surat desa.' }}</small>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7 d-flex flex-column gap-3">
            <div class="card app-card">
                <div class="card-body d-flex flex-column gap-3">
                    <h2 class="app-card-title fw-semibold mb-1">2. Pilih Jenis Surat</h2>
                    <div>
                        <label for="letter-type" class="form-label app-field-label">Jenis Surat</label>                    
                        
                        <select
                            id="letter-type"
                            class="form-select app-touch-target"
                            name="jenis_surat_id"
                            disabled
                        >
                            <option value="">Pilih kategori surat terlebih dahulu</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card app-card">
                <div class="card-body d-flex flex-column gap-3">
                    <h2 class="app-card-title fw-semibold mb-1">3. Cari Warga dengan NIK</h2>
                    <div>
                        <label for="resident-nik" class="form-label app-field-label">NIK</label>
                        <div class="row g-2">
                            <div class="col-sm"><input id="resident-nik" name="nik" class="form-control app-touch-target" placeholder="Masukkan 16 digit NIK" inputmode="numeric" maxlength="16" pattern="\d{16}" autocomplete="off" disabled></div>
                            <div class="col-12 col-sm-auto"><button type="button" class="btn btn-primary app-touch-target w-100" data-search-resident disabled><i class="bi bi-search me-1"></i>Cari Warga</button></div>
                        </div>
                    </div>
                    <div class="app-search-message d-none" data-search-message></div>
                    <div class="card border-success bg-light d-none" data-resident-card>
                            <div class="card-body">
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <i class="bi bi-person-check-fill text-success fs-5"></i>
                                    <h3 class="h6 fw-bold mb-0">Data Warga Ditemukan</h3>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12">
                                        <small class="text-muted d-block">Nama Lengkap</small>
                                        <strong data-resident-field="nama_lengkap">-</strong>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">NIK</small>
                                        <span data-resident-field="nik">-</span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Jenis Kelamin</small>
                                        <span data-resident-field="jenis_kelamin">-</span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Tempat, Tanggal Lahir</small>
                                        <span>
                                            <span data-resident-field="tempat_lahir">-</span>,
                                            <span data-resident-field="tanggal_lahir">-</span>
                                        </span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Agama</small>
                                        <span data-resident-field="agama">-</span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Status Perkawinan</small>
                                        <span data-resident-field="status_perkawinan">-</span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Pekerjaan</small>
                                        <span data-resident-field="pekerjaan">-</span>
                                    </div>

                                    <div class="col-12">
                                        <small class="text-muted d-block">Alamat</small>
                                        <span data-resident-field="alamat">-</span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">RT / RW</small>
                                        <span>
                                            <span data-resident-field="rt">-</span> /
                                            <span data-resident-field="rw">-</span>
                                        </span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Kedusunan</small>
                                        <span data-resident-field="kedusunan">-</span>
                                    </div>
                                </div>
                            </div>
                    </div>
                    <x-info-alert>Pastikan NIK yang dimasukkan sudah benar. Data warga akan diambil dari database desa.</x-info-alert>
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button
                    type="button"
                    class="btn btn-primary app-touch-target"
                    data-continue-letter
                    disabled
                >
                    Selanjutnya <i class="bi bi-arrow-right"></i>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection