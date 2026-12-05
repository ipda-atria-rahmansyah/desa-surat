@extends('layouts.app')

@section('content')
<div class="app-create-letter"
     x-data="letterForm()"
     data-lookup-url="{{ route('surat.warga.lookup') }}"
     data-jenis-url="{{ route('surat.jenis-by-kategori', ['kategoriSurat' => '__ID__']) }}">
    <div class="mb-3">
        <h1 class="app-page-title fw-bold mb-1">Buat Surat</h1>
        <p class="app-description mb-0">Silakan pilih kategori dan jenis surat, kemudian cari data warga berdasarkan NIK.</p>
    </div>

    <x-letter-stepper :current="1" />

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
                                :class="{ 'selected': category === {{ $category->id_kategori_surat }} }"
                                @click="selectCategory({{ $category->id_kategori_surat }})"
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
                            x-model="letterType"
                            :disabled="isLoadingTypes || !category || letterTypes.length === 0"
                        >
                            <option
                                value=""
                                x-text="
                                    isLoadingTypes
                                        ? 'Memuat jenis surat...'
                                        : (!category
                                            ? 'Pilih kategori surat terlebih dahulu'
                                            : (letterTypes.length === 0
                                                ? 'Belum ada jenis surat aktif'
                                                : 'Pilih jenis surat'))
                                "
                            ></option>

                            <template x-for="type in letterTypes" :key="type.id_jenis_surat">
                                <option
                                    :value="String(type.id_jenis_surat)"
                                    x-text="type.nama_jenis"
                                ></option>
                            </template>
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
                            <div class="col-sm"><input id="resident-nik" class="form-control app-touch-target" placeholder="Masukkan 16 digit NIK" x-model="nik"></div>
                            <div class="col-12 col-sm-auto"><button type="button" class="btn btn-primary app-touch-target w-100" @click="searchNik()"><i class="bi bi-search me-1"></i>Cari Warga</button></div>
                        </div>
                    </div>
                    <template x-if="searchMessage"><div class="app-search-message" x-text="searchMessage"></div></template>
                    <template x-if="resident">
                        <div class="card border-success bg-light">
                            <div class="card-body">
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <i class="bi bi-person-check-fill text-success fs-5"></i>
                                    <h3 class="h6 fw-bold mb-0">Data Warga Ditemukan</h3>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12">
                                        <small class="text-muted d-block">Nama Lengkap</small>
                                        <strong x-text="resident.nama_lengkap || '-'"></strong>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">NIK</small>
                                        <span x-text="resident.nik || '-'"></span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Jenis Kelamin</small>
                                        <span x-text="resident.jenis_kelamin || '-'"></span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Tempat, Tanggal Lahir</small>
                                        <span>
                                            <span x-text="resident.tempat_lahir || '-'"></span>,
                                            <span x-text="resident.tanggal_lahir || '-'"></span>
                                        </span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Agama</small>
                                        <span x-text="resident.agama || '-'"></span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Status Perkawinan</small>
                                        <span x-text="resident.status_perkawinan || '-'"></span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Pekerjaan</small>
                                        <span x-text="resident.pekerjaan || '-'"></span>
                                    </div>

                                    <div class="col-12">
                                        <small class="text-muted d-block">Alamat</small>
                                        <span x-text="resident.alamat || '-'"></span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">RT / RW</small>
                                        <span>
                                            <span x-text="resident.rt || '-'"></span> /
                                            <span x-text="resident.rw || '-'"></span>
                                        </span>
                                    </div>

                                    <div class="col-md-6">
                                        <small class="text-muted d-block">Kedusunan</small>
                                        <span x-text="resident.kedusunan || '-'"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                    <x-info-alert>Pastikan NIK yang dimasukkan sudah benar. Data warga akan diambil dari database desa.</x-info-alert>
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button
                    type="button"
                    class="btn btn-primary app-touch-target"
                    :disabled="!canContinue"
                    @click="goToStepFour()"
                >
                    Selanjutnya <i class="bi bi-arrow-right"></i>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection