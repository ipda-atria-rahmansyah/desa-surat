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

            <a href="{{ route('warga.export', request()->query()) }}"
            class="btn btn-sm btn-outline-primary d-inline-flex align-items-center justify-content-center gap-2 py-2">
                <i class="bi bi-download"></i>
                <span>Export Excel</span>
            </a>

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
@endsection
