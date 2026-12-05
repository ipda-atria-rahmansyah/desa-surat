@extends('layouts.app')

@section('content')
<div class="d-flex flex-column gap-3">

    {{-- Header Dashboard --}}
    <div class="row align-items-center g-3">
        <div class="col-md">
            <h1 class="app-page-title fw-bold mb-1">Dashboard</h1>

            <div class="app-welcome fw-semibold mb-1">
                Selamat datang,
                <span class="app-welcome-highlight fw-bold">
                    {{ $userName }}!
                </span>
            </div>

            <div class="app-description">
                Berikut adalah ringkasan data sistem surat menyurat desa.
            </div>
        </div>

        <div class="col-12 col-md-auto">
            <div class="app-date-chip d-flex align-items-center gap-2">
                <i class="bi bi-calendar3"></i>
                <span>{{ $today }}</span>
            </div>
        </div>
    </div>

    {{-- Statistik --}}
    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3">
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
                        <h2 class="app-card-title fw-semibold mb-0">
                            Surat Terbaru
                        </h2>

                        <a href="{{ route('arsip.index') }}"
                           class="app-link d-flex align-items-center gap-1">
                            Lihat Semua
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table app-table align-middle">
                            <thead>
                                <tr>
                                    <th>No. Surat</th>
                                    <th>Jenis Surat</th>
                                    <th>Nama Warga</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($letters as $letter)
                                    <tr>
                                        <td>{{ $letter['number'] }}</td>
                                        <td>{{ $letter['type'] }}</td>
                                        <td>{{ $letter['resident'] }}</td>
                                        <td>{{ $letter['date'] }}</td>
                                        <td>
                                            <x-status-badge :status="$letter['status']" />
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">
                                            Belum ada surat yang tersedia.
                                        </td>
                                    </tr>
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

                        <div class="app-donut {{ $totalCategoryLetters === 0 ? 'app-donut--empty' : '' }} d-flex align-items-center justify-content-center"
                             role="img"
                             aria-label="Grafik surat per kategori">

                            <div class="app-donut-hole d-flex flex-column align-items-center justify-content-center">
                                <span class="app-chart-total fw-bold">
                                    {{ number_format($totalCategoryLetters, 0, ',', '.') }}
                                </span>

                                <span class="app-chart-caption">
                                    Total Surat
                                </span>
                            </div>

                        </div>

                        <div class="app-legend d-flex flex-column gap-2">
                            @forelse ($categories as $category)
                                <div class="d-flex align-items-center gap-2">
                                    <span class="app-legend-swatch app-legend-swatch--{{ $category['tone'] }}"></span>

                                    <span>{{ $category['name'] }}</span>

                                    <span class="ms-auto">
                                        {{ number_format($category['value'], 0, ',', '.') }}
                                    </span>
                                </div>
                            @empty
                                <div class="text-muted small">
                                    Belum ada data kategori surat.
                                </div>
                            @endforelse
                        </div>

                    </div>

                </div>
            </div>
        </div>

    </div>

    {{-- Aktivitas Pengguna: Khusus Admin --}}
    @if ($isAdmin)
        <div class="card app-card">
            <div class="card-body">

                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="app-card-title fw-semibold mb-0">
                        Aktivitas Pengguna Terbaru
                    </h2>
                </div>

                <div class="table-responsive">
                    <table class="table app-table align-middle">
                        <thead>
                            <tr>
                                <th>Pengguna</th>
                                <th>Aktivitas</th>
                                <th>Modul</th>
                                <th>Keterangan</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($activities as $activity)
                                <tr>
                                    <td>
                                        {{ $activity->user?->name ?? 'Pengguna tidak ditemukan' }}
                                    </td>

                                    <td>
                                        {{ $activity->activity }}
                                    </td>

                                    <td>
                                        {{ $activity->module }}
                                    </td>

                                    <td>
                                        {{ $activity->description ?? '-' }}
                                    </td>

                                    <td>
                                        {{ $activity->created_at
                                            ? $activity->created_at->locale('id')->translatedFormat('d M Y H:i')
                                            : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        Belum ada aktivitas pengguna.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    @endif

</div>
@endsection
