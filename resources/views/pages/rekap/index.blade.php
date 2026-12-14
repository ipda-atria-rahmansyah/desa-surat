@extends('layouts.app')

{{--
    Halaman rekapitulasi surat.
    Data grafik, kartu, tabel, dan opsi filter dikirim oleh ModulePageController
    dari RekapData; view hanya menampilkan nilai ter-escape dari server.
--}}
@section('content')
    <div class="app-rekap-page">
        <div class="d-flex flex-column flex-xl-row align-items-xl-end justify-content-between gap-4 mb-4">
            <div>
                <h1 class="app-page-title fw-bold mb-1">Rekapitulasi Surat</h1>
                <p class="app-description mb-0">Ringkasan dan laporan data surat yang telah dibuat.</p>
            </div>
            {{-- jangan di hapus dulu  --}}
            {{-- <form class="app-rekap-top-filter d-flex flex-column flex-sm-row gap-2" method="get"
                action="{{ route('rekap.index') }}" novalidate>
                <input type="hidden" name="kategori" value="{{ request('kategori') }}">
                <input type="hidden" name="periode" value="{{ request('periode', 'semua') }}">
                <input type="hidden" name="persentase" value="{{ request('persentase', 'semua') }}">
                <label class="visually-hidden" for="rekap-tanggal-mulai">Tanggal mulai</label>
                <div class="input-group app-rekap-date"><span class="input-group-text"><i
                            class="bi bi-calendar3"></i></span><input id="rekap-tanggal-mulai" class="form-control"
                        type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}"
                        aria-label="Tanggal mulai"></div>
                <label class="visually-hidden" for="rekap-tanggal-selesai">Tanggal selesai</label>
                <div class="input-group app-rekap-date"><span class="input-group-text"><i
                            class="bi bi-calendar3"></i></span><input id="rekap-tanggal-selesai" class="form-control"
                        type="date" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}"
                        aria-label="Tanggal selesai"></div>
                <a class="btn btn-outline-secondary app-rekap-reset d-flex justify-content-center align-items-center"
                    href="{{ route('rekap.index') }}" aria-label="Reset filter"><i
                        class="bi bi-arrow-counterclockwise"></i></a>
                <button class="btn btn-primary w-100 app-rekap-filter" type="submit"><i class="bi bi-funnel-fill me-1"
                        aria-hidden="true"></i>Filter</button>
            </form> --}}
        </div>
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3 mb-3">
            <div class="col"><x-stat-card label="Total Surat" :value="$total" note="Dalam periode"
                    icon="bi-file-earmark-text-fill" tone="green" /></div>
            <div class="col"><x-stat-card label="Surat untuk Warga" :value="$suratUntukWarga" note="Memiliki data warga"
                    icon="bi-people-fill" tone="blue" /></div>
            {{-- <div class="col"><x-stat-card label="Surat Lainnya" :value="$suratLainnya" note="Tanpa data warga"
                    icon="bi-folder-fill" tone="green" /></div> --}}
            <div class="col"><x-stat-card label="Perubahan" value="{{ $change >= 0 ? '+' : '' }}{{ $change }}%"
                    note="Dari periode sebelumnya" icon="bi-bar-chart-fill" tone="orange" /></div>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-12 col-xl-6">
                <div class="card app-card h-100">
                    <div class="card-body">
                        <h2 class="app-card-title fw-semibold mb-3"><i class="bi bi-pie-chart-fill text-primary me-2"
                                aria-hidden="true"></i>Grafik Surat per Kategori</h2>@php($pieParts = $detail->map(fn($item) => $total > 0 ? ($item['jumlah'] / $total) * 360 : 0))<div
                            class="app-rekap-pie-wrap d-flex flex-column flex-md-row align-items-center justify-content-center gap-4">
                            <div class="app-rekap-pie"
                                @if ($total > 0) style="--app-rekap-pie: {{ $detail->map(fn($item, $index) => 'var(--app-rekap-color-' . $item['key'] . ') ' . $pieParts->take($index)->sum() . 'deg ' . $pieParts->take($index + 1)->sum() . 'deg')->implode(', ') }}" @endif>
                                <div class="app-rekap-pie-hole"><strong>{{ $total }}</strong><small>Total
                                        Surat</small></div>
                            </div>
                            <ul class="list-unstyled app-rekap-legend mb-0">
                                @foreach ($detail as $item)
                                    <li class="d-flex align-items-center gap-2 mb-2"><span
                                            class="app-rekap-swatch app-rekap-swatch--{{ $item['key'] }}"></span><span
                                            class="flex-grow-1">{{ $item['label'] }}</span><strong>{{ $item['jumlah'] }}</strong>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-xl-6">
                <div class="card app-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h2 class="app-card-title fw-semibold mb-0"><i
                                    class="bi bi-bar-chart-line-fill text-primary me-2" aria-hidden="true"></i>Grafik Surat
                                per Bulan</h2>
                            <form method="get" action="{{ route('rekap.index') }}"
                                class="d-inline-flex align-items-center" novalidate>
                                <input type="hidden" name="kategori" value="{{ request('kategori') }}">
                                <input type="hidden" name="periode" value="{{ request('periode', 'semua') }}">
                                <input type="hidden" name="persentase" value="{{ request('persentase', 'semua') }}">
                                <input type="hidden" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}">

                                <label class="small text-body-secondary me-2 mb-0" for="rekap-tahun">Tahun:</label>
                                <select id="rekap-tahun" class="form-select d-inline-block w-auto" name="tahun"
                                    onchange="this.form.submit()">
                                    @foreach ($years as $year)
                                        <option value="{{ $year }}" @selected($selectedYear === (int) $year)>
                                            {{ $year }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        </div>
                        <div class="app-rekap-months d-flex align-items-end justify-content-around gap-2">
                            @forelse ($monthly as $month)
                                <div class="d-flex flex-column align-items-center gap-1 flex-fill">
                                    <strong>{{ $month['jumlah'] }}</strong><span class="app-rekap-bar"
                                        style="height: {{ $total > 0 ? max(12, ($month['jumlah'] / max($monthly->max('jumlah'), 1)) * 140) : 12 }}px"></span><small>{{ $month['label'] }}</small>
                            </div>@empty<span class="text-body-secondary py-5">Belum ada data surat pada periode yang
                                    dipilih.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card app-card">
            <div class="card-body">
                <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mb-3">
                    <h2 class="app-card-title fw-semibold mb-0"><i class="bi bi-pie-chart-fill text-primary me-2"
                            aria-hidden="true"></i>Detail Rekapitulasi</h2>
                    <div class="d-flex flex-column flex-md-row gap-2">
                        <form method="get" action="{{ route('rekap.index') }}" class="d-flex  gap-2" novalidate>
                            <input type="hidden" name="tahun" value="{{ request('tahun', now('Asia/Jakarta')->year) }}">
                            <input type="hidden" name="kategori" value="{{ request('kategori') }}">
                            <input type="hidden" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}">
                            <input type="hidden" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}">
                            <select class="form-select" name="periode" aria-label="Filter periode">
                                <option value="semua" @selected(request('periode', 'semua') === 'semua')>Semua Periode</option>
                                <option value="bulan_ini" @selected(request('periode') === 'bulan_ini')>Bulan Ini</option>
                                <option value="tiga_bulan" @selected(request('periode') === 'tiga_bulan')>3 Bulan Terakhir</option>
                                <option value="tahun_ini" @selected(request('periode') === 'tahun_ini')>Tahun Ini</option>
                            </select>
                            <select class="form-select" name="persentase" aria-label="Filter persentase">
                                <option value="semua" @selected(request('persentase', 'semua') === 'semua')>Semua Persentase</option>
                                <option value="tinggi" @selected(request('persentase') === 'tinggi')>Tinggi (&gt; 20%)</option>
                                <option value="sedang" @selected(request('persentase') === 'sedang')>Sedang (10–20%)</option>
                                <option value="rendah" @selected(request('persentase') === 'rendah')>Rendah (&lt; 10%)</option>
                            </select>
                            <a class="btn btn-outline-secondary app-rekap-reset d-flex justify-content-center align-items-center"
                                href="{{ route('rekap.index') }}" aria-label="Reset filter"><i
                                    class="bi bi-arrow-counterclockwise"></i></a>
                            <button class="btn btn-primary w-100 app-rekap-filter" type="submit"><i
                                    class="bi bi-funnel-fill me-1" aria-hidden="true"></i>Filter</button>
                        </form>
                        <a class="btn btn-success d-flex justify-content-center align-items-center"
                            href="{{ route('rekap.export', request()->only(['tahun', 'kategori', 'periode', 'persentase', 'tanggal_mulai', 'tanggal_selesai'])) }}"><i
                                class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i>Export Excel</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table app-table align-middle">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kategori Surat</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Persentase</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($detail as $item)
                                <tr>
                                    <td>#{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</td>
                                    <td>{{ $item['label'] }}</td>
                                    <td class="text-end">{{ $item['jumlah'] }}</td>
                                    <td class="text-end">
                                        <div class="d-flex align-items-center justify-content-end gap-2">
                                            <span>{{ $item['persentase'] }}%</span>
                                            <div class="progress app-rekap-progress">
                                                <div class="progress-bar bg-primary" role="progressbar"
                                                    style="width: {{ $item['persentase'] }}%"
                                                    aria-valuenow="{{ $item['persentase'] }}" aria-valuemin="0"
                                                    aria-valuemax="100"></div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="2">Total</td>
                                <td class="text-end">{{ $total }}</td>
                                <td class="text-end">{{ $total > 0 ? '100%' : '0%' }}</td>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
