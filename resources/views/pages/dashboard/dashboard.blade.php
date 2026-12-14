{{--
    Dashboard server-rendered untuk Admin dan Operator.
    Dipakai oleh route dashboard; variabel berasal dari DashboardController dan
    sumber data dashboard dengan kontrak yang sama untuk Admin dan Operator.
--}}
@extends('layouts.app')

@section('content')
<div class="d-flex flex-column gap-3">

    {{-- Header Dashboard --}}
    <div class="row align-items-center g-3">
        <div class="col-md">
            <h1 class="app-page-title fw-bold mb-1">Dashboard</h1>
            <div class="app-welcome fw-semibold mb-1">Selamat datang, <span class="app-welcome-highlight fw-bold">{{ $roleLabel }}</span></div>
            <div class="app-description">Berikut adalah ringkasan data sistem surat menyurat desa.</div>
        </div>
        <div class="col-12 col-md-auto"><div class="app-date-chip d-flex align-items-center gap-2"><i class="bi bi-calendar3"></i><span>{{ $todayLabel }}</span></div></div>
    </div>

    <div class="row {{ $statisticsGrid }} g-3">
        @foreach ($statistics as $statistic)
            <div class="col">
                <x-stat-card
                    :label="$statistic['label']"
                    :value="$statistic['value']"
                    :note="$statistic['note']"
                    :icon="$statistic['icon']"
                    :tone="$statistic['tone']"
                />
            </div>
        @endforeach
    </div>

    {{-- Surat Terbaru dan Grafik --}}
    <div class="row g-3">

        {{-- Surat Terbaru --}}
        <div class="col-12 col-xl-8">
            <div class="card app-card h-100">
                <div class="card-body">

                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="app-card-title fw-semibold mb-0">Surat Terbaru</h2>
                        <a href="#" class="app-link d-flex align-items-center gap-1">Lihat Semua <i class="bi bi-arrow-right"></i></a>
                    </div>

                    <div class="table-responsive">
                        <table class="table app-table align-middle">
                            <thead><tr><th>No. Surat</th><th>Jenis Surat</th><th>Nama Warga</th><th>Tanggal</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse ($letters as $letter)
                                    <tr><td>{{ $letter['number'] }}</td><td>{{ $letter['type'] }}</td><td>{{ $letter['resident'] }}</td><td>{{ $letter['date'] }}</td><td><x-status-badge :status="$letter['status']" /></td></tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-body-secondary py-4">Belum ada surat terbaru.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>

        {{-- Grafik Surat per Kategori --}}
        <div class="col-12 col-xl-4">
            <div class="card app-card h-100">
                <div class="card-body">

                    <h2 class="app-card-title fw-semibold mb-3">
                        Grafik Surat per Kategori
                    </h2>

                    <div class="app-chart gap-2">
                        <div class="app-donut {{ $categoryTotal === 0 ? 'app-donut--empty' : '' }} d-flex align-items-center justify-content-center" @if ($categoryTotal > 0) style="--app-donut-people-end: {{ $categories[0]['end'] ?? 0 }}deg; --app-donut-business-end: {{ $categories[1]['end'] ?? 0 }}deg; --app-donut-welfare-end: {{ $categories[2]['end'] ?? 0 }}deg;" @endif role="img" aria-label="Grafik surat per kategori">
                            <div class="app-donut-hole d-flex flex-column align-items-center justify-content-center"><span class="app-chart-total fw-bold">{{ number_format($categoryTotal, 0, ',', '.') }}</span><span class="app-chart-caption">Total Surat</span></div>
                        </div>

                        <div class="app-legend d-flex flex-column gap-2 small">
                            @forelse ($categories as $category)
                                <div class="d-flex align-items-center gap-2">
                                    <span class="app-legend-swatch app-legend-swatch--{{ $category['tone'] }}"></span>

                                    <span>{{ $category['name'] }}</span>

                                    <span class="ms-auto">
                                        {{ number_format($category['value'], 0, ',', '.') }}
                                    </span>
                                </div>
                            @empty
                                <div class="text-muted">Belum ada data kategori surat.</div>
                            @endforelse
                        </div>

                    </div>

                </div>
            </div>
        </div>

    </div>

    @if ($isAdmin)
        <div class="card app-card">
            <div class="card-body">
                <h2 class="app-card-title fw-semibold mb-3">Log Aktivitas</h2>
                <div class="table-responsive">
                    <table class="table app-table align-middle small">
                        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Modul</th><th>Deskripsi</th></tr></thead>
                        <tbody>
                            @forelse ($activities as $activity)
                                <tr><td>{{ $activity['date'] }}</td><td>{{ $activity['user'] }} <span class="text-body-secondary">({{ $activity['role'] }})</span></td><td><x-status-badge :status="$activity['activity']" /></td><td>{{ $activity['module'] }}</td><td>{{ $activity['description'] }}</td></tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-body-secondary py-4">Belum ada log aktivitas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
