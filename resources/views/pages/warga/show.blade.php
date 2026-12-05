@extends('layouts.app')

@section('content')
<div class="app-warga-form-page">

    <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3 mb-4">
        <div>
            <h1 class="app-page-title fw-bold mb-2">Detail Data Warga</h1>
            <p class="app-warga-description mb-0">
                Informasi lengkap data warga yang tersimpan dalam sistem.
            </p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('warga.index') }}"
               class="btn app-warga-form-cancel d-inline-flex align-items-center gap-2">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali</span>
            </a>

            <a href="{{ route('warga.edit', $warga->id_warga) }}"
               class="btn app-warga-add-button d-inline-flex align-items-center gap-2">
                <i class="bi bi-pencil-fill"></i>
                <span>Edit Data</span>
            </a>
        </div>
    </div>

    {{-- IDENTITAS WARGA --}}
    <div class="card app-card mb-4">
        <div class="card-body">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-person-fill me-2"></i>
                    Identitas Warga
                </h5>

                @if ($warga->is_active)
                    <span class="badge bg-success">Aktif</span>
                @else
                    <span class="badge bg-secondary">Nonaktif</span>
                @endif
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Nama Lengkap</small>
                    <div class="fw-semibold">{{ $warga->nama_lengkap }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">NIK</small>
                    <div class="fw-semibold">{{ $warga->nik }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Nomor KK</small>
                    <div>{{ $warga->no_kk ?: '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Jenis Kelamin</small>
                    <div>{{ $warga->jenis_kelamin ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- DATA KELAHIRAN --}}
    <div class="card app-card mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-4">
                <i class="bi bi-calendar-event me-2"></i>
                Data Kelahiran
            </h5>

            <div class="row g-4">
                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Tempat Lahir</small>
                    <div>{{ $warga->tempat_lahir ?: '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Tanggal Lahir</small>
                    <div>
                        {{ $warga->tanggal_lahir?->format('d-m-Y') ?? '-' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- DATA PRIBADI --}}
    <div class="card app-card mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-4">
                <i class="bi bi-house-fill me-2"></i>
                Data Pribadi dan Alamat
            </h5>

            <div class="row g-4">
                <div class="col-12">
                    <small class="text-muted d-block mb-1">Alamat</small>
                    <div>{{ $warga->alamat ?: '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">RT</small>
                    <div>{{ $warga->rt ?: '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">RW</small>
                    <div>{{ $warga->rw ?: '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Kedusunan</small>
                    <div>{{ $warga->kedusunan ?: '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">SHDK</small>
                    <div>{{ $warga->shdk ?: '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Agama</small>
                    <div>{{ $warga->agama ?: '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Status Perkawinan</small>
                    <div>{{ $warga->status_perkawinan ?: '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Pendidikan Terakhir</small>
                    <div>{{ $warga->pendidikan_terakhir ?: '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Pekerjaan</small>
                    <div>{{ $warga->pekerjaan ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- DATA ORANG TUA --}}
    <div class="card app-card mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-4">
                <i class="bi bi-people-fill me-2"></i>
                Data Orang Tua
            </h5>

            <div class="row g-4">
                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Nama Ibu</small>
                    <div>{{ $warga->nama_ibu ?: '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Nama Ayah</small>
                    <div>{{ $warga->nama_ayah ?: '-' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- INFORMASI PENCATATAN --}}
    <div class="card app-card mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-4">
                <i class="bi bi-clock-history me-2"></i>
                Informasi Pencatatan
            </h5>

            <div class="row g-4">
                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Desa</small>
                    <div>{{ $warga->desa?->nama_desa ?? '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Dibuat Oleh</small>
                    <div>{{ $warga->pembuat?->name ?? '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Terakhir Diubah Oleh</small>
                    <div>{{ $warga->pengubah?->name ?? '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Tanggal Dibuat</small>
                    <div>{{ $warga->created_at?->format('d-m-Y H:i') ?? '-' }}</div>
                </div>

                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Terakhir Diperbarui</small>
                    <div>{{ $warga->updated_at?->format('d-m-Y H:i') ?? '-' }}</div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection