@extends('layouts.app')
@section('content')
<div class="app-warga-page">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="app-page-title fw-bold mb-2">Data Warga</h1>
            <p class="app-warga-description mb-0">Kelola data warga untuk kebutuhan administrasi surat-menyurat.</p>
        </div>

        <div class="d-flex flex-column flex-sm-row gap-2">
            <a href="{{ route('warga.import') }}"
            class="btn btn-sm btn-outline-success d-inline-flex align-items-center justify-content-center gap-2 py-2">
                <i class="bi bi-file-earmark-excel"></i>
                <span>Import Excel</span>
            </a>

            <button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center justify-content-center gap-2 py-2"
                data-bs-toggle="modal" data-bs-target="#wargaExportModal">
                <i class="bi bi-download"></i>
                <span>Export Excel</span>
            </button>

            <a href="{{ route('warga.create') }}"
            class="btn btn-sm app-warga-add-button d-inline-flex align-items-center justify-content-center gap-2 py-2">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Warga</span>
            </a>
        </div>
    </div>

    <form class="app-warga-search input-group mb-3"
        method="GET"
        action="{{ route('warga.index') }}"
        data-warga-search-form>

        <span class="input-group-text">
            <i class="bi bi-search"></i>
        </span>

        <label class="visually-hidden" for="warga-search">
            Cari nama atau NIK
        </label>

        <input
            id="warga-search"
            name="q"
            type="search"
            class="form-control"
            value="{{ request('q') }}"
            placeholder="Cari nama, NIK, atau alamat..."
            aria-label="Cari nama atau NIK"
            autocomplete="off"
        >

        <label class="visually-hidden" for="warga-status">
            Filter status warga
        </label>

        <select
            id="warga-status"
            name="status"
            class="form-select"
            aria-label="Filter status warga"
            onchange="this.form.requestSubmit()"
        >
            <option value="" {{ request('status') === '' || request('status') === null ? 'selected' : '' }}>
                Semua Status
            </option>
            <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>
                Aktif
            </option>
            <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>
                Nonaktif
            </option>
        </select>
    </form>

    <div class="card app-card app-warga-card" data-warga-results aria-live="polite">
        @include('pages.warga.partials.results')
    </div>
</div>

<div class="modal fade" id="wargaExportModal" tabindex="-1" aria-labelledby="wargaExportModalLabel" aria-hidden="true"
    data-warga-export data-count-url="{{ route('warga.export.count') }}" data-export-url="{{ route('warga.export') }}">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="wargaExportModalLabel">Filter Export Data</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form method="GET" action="{{ route('warga.export') }}" data-warga-export-form novalidate>
                <div class="modal-body">
                    <div class="alert alert-danger d-none" role="alert" data-warga-export-error></div>
                    <fieldset class="mb-3">
                        <legend class="form-label fs-6 fw-semibold">Status data</legend>
                        <div class="row row-cols-3 g-2">
                            <div class="col"><input class="btn-check" type="radio" name="status" id="export-status-semua" value="" checked data-warga-export-status><label class="btn btn-outline-secondary w-100" for="export-status-semua">Semua</label></div>
                            <div class="col"><input class="btn-check" type="radio" name="status" id="export-status-aktif" value="aktif" data-warga-export-status><label class="btn btn-outline-success w-100" for="export-status-aktif">Aktif</label></div>
                            <div class="col"><input class="btn-check" type="radio" name="status" id="export-status-nonaktif" value="nonaktif" data-warga-export-status><label class="btn btn-outline-danger w-100" for="export-status-nonaktif">Tidak Aktif</label></div>
                        </div>
                    </fieldset>
                    <fieldset class="mb-3">
                        <legend class="form-label fs-6 fw-semibold">Tanggal Periode</legend>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-period="all">Semua Periode</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-period="7days">7 Hari Terakhir</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-period="month">Bulan ini</button>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label" for="export-tanggal-mulai">Dari Tanggal</label><input class="form-control" type="date" id="export-tanggal-mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" data-warga-export-start><div class="invalid-feedback" data-warga-export-start-error></div></div>
                            <div class="col-md-6"><label class="form-label" for="export-tanggal-selesai">Sampai Tanggal</label><input class="form-control" type="date" id="export-tanggal-selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" data-warga-export-end><div class="invalid-feedback" data-warga-export-end-error></div></div>
                        </div>
                    </fieldset>
                    <div class="alert alert-info d-flex align-items-center gap-2 mb-0" role="status">
                        <i class="bi bi-list-ul" aria-hidden="true"></i>
                        <span>Estimasi data siap di export: <strong data-warga-export-count>Memuat...</strong> baris</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" data-warga-export-submit>
                        <span data-warga-export-submit-label>Simpan Data</span>
                        <span class="spinner-border spinner-border-sm d-none" aria-hidden="true" data-warga-export-spinner></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
