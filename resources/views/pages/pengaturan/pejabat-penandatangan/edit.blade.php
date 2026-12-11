@extends('layouts.app')

@section('content')
<div class="app-pengaturan-page app-pengguna-form-page">
    <div class="mb-4">
        <h1 class="app-page-title fw-bold mb-1">Edit Pejabat Penandatangan</h1>
        <p class="app-description mb-0">Perbarui informasi pejabat yang berwenang menandatangani surat.</p>
    </div>

    <div class="card app-card app-pengguna-form-card">
        <div class="app-pengguna-form-heading d-flex align-items-center gap-3">
            <i class="bi bi-person-badge-fill" aria-hidden="true"></i>
            <h2 class="app-card-title fw-semibold mb-0">Informasi Pejabat</h2>
        </div>

        @include('pages.pengaturan.pejabat-penandatangan.partials.form', [
            'pejabat' => $pejabat,
            'statusAktifDefault' => $statusAktifDefault,
        ])
    </div>
</div>
@endsection
